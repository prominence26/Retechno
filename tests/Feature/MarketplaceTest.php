<?php
namespace Tests\Feature;

use App\Models\{Conversation, DeviceBrand, DeviceCategory, DeviceListing, DeviceModel, DeviceReferenceProfile, EnvironmentalLedger, HardwareReferenceSource, Order, User};
use App\Services\{ImpactService, ListingService, PaymentService};
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\{DB, Http, Notification, Storage};
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Inertia;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class MarketplaceTest extends TestCase
{
    use RefreshDatabase;

    private User $seller;
    private User $buyer;
    private DeviceReferenceProfile $reference;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seller = $this->user('seller', 'seller');
        $this->buyer = $this->user('buyer');
        $brand = DeviceBrand::create(['name' => 'Test OEM']);
        $category = DeviceCategory::create(['slug' => 'laptop', 'name' => 'Laptops']);
        $device = DeviceModel::create(['identifier' => 'oem-13', 'name' => 'Example 13',
            'device_brand_id' => $brand->id, 'device_category_id' => $category->id]);
        $source = HardwareReferenceSource::create(['url' => 'https://example.test/reference', 'verified_on' => now()->toDateString()]);
        $this->reference = $device->profiles()->create(['hardware_reference_source_id' => $source->id,
            'max_ram' => 16, 'ram_options' => [8,16], 'storage_options' => [256,512], 'configurations' => [[8,256],[16,512]],
            'architecture' => 'ARM64', 'serial_pattern' => 'OEM[0-9]{6}', 'mass_kg' => '1.200000', 'carbon_kg' => '125.000000']);
        Storage::fake('local');
    }

    public function test_registration_email_verification_username_login_and_admin_rejection(): void
    {
        Notification::fake();
        $data = ['name'=>'New Member','username'=>'new_member','email'=>'new@example.test',
            'password'=>'local-password-123','password_confirmation'=>'local-password-123','role'=>'admin'];
        $this->post('/register', $data)->assertSessionHasErrors('role');
        $this->post('/register', [...$data,'role'=>'buyer'])->assertRedirect('/verify-email');
        $user = User::where('email', $data['email'])->firstOrFail();
        $this->assertFalse($user->hasVerifiedEmail());
        Notification::assertSentTo($user, VerifyEmail::class);
        $url = Notification::sent($user, VerifyEmail::class)->first()->toMail($user)->actionUrl;
        $this->get($url)->assertRedirect('/');
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        $this->post('/logout')->assertRedirect('/');
        $this->post('/login', ['login'=>'NEW_MEMBER','password'=>$data['password']])->assertRedirect('/');
        $this->assertAuthenticatedAs($user);
    }

    public function test_preview_registration_reports_missing_mail_delivery(): void
    {
        $this->app['env'] = 'preview';
        config(['retecho.hosted_preview' => true, 'mail.default' => 'array']);
        $this->seller->forceFill(['email_verified_at' => null])->save();

        $this->actingAs($this->seller)->get('/verify-email')->assertInertia(fn (Inertia $page) => $page
            ->component('Auth')->where('verificationMailAvailable', false));
        $this->withSession(['_token' => 'test-token'])->from('/verify-email')
            ->post('/verify-email', ['_token' => 'test-token'])->assertRedirect('/verify-email')->assertSessionHas('error');
        $this->get('/sell/new')->assertRedirect('/verify-email');
    }

    public function test_phone_codes_have_cooldown_attempt_limit_and_single_use(): void
    {
        config(['retecho.otp_test_inbox'=>true]);
        $this->actingAs($this->buyer)->post('/verify-phone/send',['phone'=>'+628123456789'])->assertRedirect();
        $code = session('otp_test_code');
        $this->assertMatchesRegularExpression('/^\d{4}$/', $code);
        $this->assertNotSame($code, DB::table('otp_challenges')->value('digest'));
        $this->post('/verify-phone/send',['phone'=>'+628123456789'])->assertSessionHasErrors('phone');
        $bad = $code==='0000'?'0001':'0000';
        for ($i=0;$i<5;$i++) $this->post('/verify-phone',['code'=>$bad])->assertSessionHasErrors('code');
        $this->post('/verify-phone',['code'=>$code])->assertSessionHasErrors('code');
        $this->travel(61)->seconds();
        $this->post('/verify-phone/send',['phone'=>'+628123456789'])->assertRedirect();
        $replacement = session('otp_test_code');
        $this->post('/verify-phone',['code'=>$replacement])->assertRedirect('/account');
        $this->assertNotNull($this->buyer->fresh()->phone_verified_at);
        $this->post('/verify-phone',['code'=>$replacement])->assertSessionHasErrors('code');
    }

    public function test_password_reset_uses_laravel_single_use_token(): void
    {
        Notification::fake();
        $this->post('/forgot-password', ['email' => $this->buyer->email])->assertRedirect();
        $notification = Notification::sent($this->buyer, ResetPassword::class)->first();
        $this->assertNotNull($notification);
        $reset = ['email' => $this->buyer->email, 'token' => $notification->token,
            'password' => 'new-local-password-2026', 'password_confirmation' => 'new-local-password-2026'];
        $this->post('/reset-password', $reset)->assertRedirect('/login');
        $this->post('/reset-password', $reset)->assertSessionHasErrors('email');
        $this->post('/login', ['login' => $this->buyer->email, 'password' => $reset['password']])->assertRedirect('/');
        $this->assertAuthenticatedAs($this->buyer);
    }

    public function test_accepted_listing_encrypts_serial_and_calculates_exact_impact_once(): void
    {
        $listing=$this->publish();
        $this->assertSame('verified',$listing->verification_status);
        $this->assertSame('OEM123456',$listing->serial);
        $this->assertNotSame($listing->serial,DB::table('device_listings')->value('serial'));
        $this->assertSame('1.1400000000',$listing->ledger->waste_kg);
        $this->assertSame('65.0000000000',$listing->ledger->co2_kg);
        $this->assertSame('0.20',$listing->ledger->reference_snapshot['battery_degradation']);
        $this->assertSame('retecho-v1',$listing->ledger->formula_version);
        $this->assertDatabaseCount('environmental_ledgers',1);
        $this->submit()->assertSessionHasErrors('hardware');
        $this->assertDatabaseCount('device_listings',1);
        $this->assertDatabaseCount('environmental_ledgers',1);
        $this->getJson('/api/v1/listings?q=Test%20OEM')->assertOk()->assertJsonPath('data.0.waste','1.14')
            ->assertJsonPath('data.0.co2','65.00')->assertJsonMissing(['serial'=>'OEM123456']);
    }

    public function test_sellers_manage_and_delete_their_own_listings(): void
    {
        $listing = $this->publish();
        $image = $listing->images()->firstOrFail();
        $this->actingAs($this->buyer)->post('/products/'.$listing->id.'/contact')->assertRedirect();
        $url = '/sell/'.$listing->id;

        $this->actingAs($this->user('other_seller', 'seller'))->delete($url)->assertForbidden();
        $this->actingAs($this->seller)->patch($url, [
            'title' => 'Updated laptop', 'description' => 'Updated condition details.', 'price' => 350000, 'condition' => 'fair',
        ])->assertSessionHasNoErrors();
        $this->get('/products/'.$listing->id)->assertInertia(fn (Inertia $page) => $page
            ->component('Product')->where('product.title', 'Updated laptop'));
        $this->delete($url)->assertRedirect('/sell')->assertSessionHas('success', 'Listing deleted.');
        $this->assertSoftDeleted($listing);
        $this->assertDatabaseHas('device_listings', ['id' => $listing->id, 'status' => 'cancelled']);
        $this->get($url)->assertNotFound();
        $this->get('/products/'.$listing->id)->assertNotFound();
        $this->get($image->url)->assertNotFound();
        $this->get('/messages')->assertInertia(fn (Inertia $page) => $page
            ->component('Messages')->where('threads.0.title', 'Updated laptop'));
    }

    public function test_sample_hardware_can_be_listed_in_the_demo_catalog(): void
    {
        $this->reference->forceFill(['demo' => true])->save();
        $this->reference->source->forceFill(['demo' => true])->save();
        config(['retecho.demo_catalog' => false]);
        $this->submit(['sample_hardware' => true])->assertForbidden();

        config(['retecho.demo_catalog' => true]);
        $this->get('/sell/new')->assertInertia(fn (Inertia $page) => $page
            ->component('Seller')->where('models.0.sample.ram', 8));
        $this->submit(['sample_hardware' => true])->assertRedirect('/sell')->assertSessionHasNoErrors();
        $listing = DeviceListing::firstOrFail();
        $this->assertTrue($listing->demo);
        $this->get('/products/'.$listing->id)->assertOk();
    }

    public function test_hosted_demo_features_stay_scoped_to_the_preview_environment(): void
    {
        config(['retecho.hosted_preview' => true, 'retecho.demo_catalog' => true, 'retecho.simulator' => true]);
        $this->app['env'] = 'production';
        $this->assertFalse(\App\Services\DeploymentPreview::catalog());
        $this->assertFalse(app(PaymentService::class)->simulatorEnabled());
        $this->app['env'] = 'preview';
        $this->assertTrue(\App\Services\DeploymentPreview::catalog());
        $this->assertTrue(app(PaymentService::class)->simulatorEnabled());
        config(['retecho.hosted_preview' => false]);
        $this->assertFalse(\App\Services\DeploymentPreview::catalog());
    }

    public function test_database_images_keep_the_same_listing_access_checks(): void
    {
        config(['retecho.database_images' => true]);
        $listing = $this->publish();
        $image = $listing->images()->firstOrFail();
        $this->assertStringStartsWith('db/', $image->path);
        $this->assertDatabaseHas('private_images', ['path' => $image->path]);
        $this->actingAs($this->buyer)->get($image->url)->assertOk()->assertHeader('Content-Type', 'image/webp');
        $listing->update(['status' => 'suspended']);
        $this->get($image->url)->assertNotFound();
        $this->actingAs($this->seller)->get($image->url)->assertOk();
    }

    #[DataProvider('rejections')]
    public function test_invalid_hardware_never_writes_listing_or_ledger(array $change, string $key, string $reason): void
    {
        $session = $this->submit($change)->assertSessionHasErrors($key);
        if ($key==='hardware') $this->assertStringContainsString($reason, session('errors')->first($key));
        $this->assertDatabaseCount('device_listings',0);
        $this->assertDatabaseCount('environmental_ledgers',0);
    }

    public static function rejections(): array
    {
        return [
            'RAM'=>[['ram'=>32],'hardware','RAM_EXCEEDS_DEVICE_LIMIT'],
            'storage'=>[['storage'=>4096],'hardware','STORAGE_NOT_SUPPORTED'],
            'serial'=>[['serial'=>'WRONG999'],'hardware','INVALID_SERIAL_FORMAT'],
            'chip'=>[['architecture'=>'x86_64'],'hardware','ARCHITECTURE_MISMATCH'],
            'unknown'=>[['model_identifier'=>'wrong'],'hardware','UNKNOWN_DEVICE_MODEL'],
            'battery'=>[['battery_health'=>101],'battery_health',''],
            'configuration'=>[['storage'=>256],'hardware','CONFIGURATION_NOT_SUPPORTED'],
        ];
    }

    public function test_incomplete_reference_is_rejected(): void
    {
        $this->reference->update(['carbon_kg'=>0]);
        $this->submit()->assertSessionHasErrors('hardware');
        $this->assertSame('REFERENCE_DATA_INCOMPLETE',session('errors')->first('hardware'));
        $this->assertDatabaseEmpty('device_listings');
        $this->assertDatabaseEmpty('environmental_ledgers');
    }

    public function test_catalog_limits_visibility_filters_and_favorites(): void
    {
        $listing=$this->publish();
        $this->getJson('/api/v1/listings?category=laptop&condition=good&min_price=250000')->assertOk()->assertJsonCount(1,'data');
        $this->getJson('/api/v1/search/suggestions?q=none')->assertExactJson([]);
        $this->actingAs($this->buyer)->post('/products/'.$listing->id.'/saved')->assertRedirect();
        $this->post('/products/'.$listing->id.'/saved')->assertRedirect();
        $this->assertDatabaseCount('saved_listings',1);
        $this->get('/saved')->assertOk();
        $this->get('/')->assertOk();
        $listing->update(['verification_status'=>'rejected']);
        $this->getJson('/api/v1/listings')->assertJsonCount(0,'data');
        $this->get('/products/'.$listing->id)->assertNotFound();
    }

    public function test_reservation_payment_shipping_completion_and_real_only_impact(): void
    {
        $listing=$this->publish();
        $order=$this->reserve($listing);
        $this->assertSame('reserved',$listing->fresh()->status);
        $this->actingAs($this->seller)->delete('/sell/'.$listing->id)->assertSessionHasErrors('listing');
        $competing=$this->user('competing');
        $this->actingAs($competing)->post('/cart/'.$listing->id)->assertNotFound();
        $this->get('/orders/'.$order->id)->assertForbidden();
        $this->actingAs($this->buyer)->post('/orders/'.$order->id.'/simulate',['status'=>'succeeded'])->assertRedirect();
        $this->post('/orders/'.$order->id.'/simulate',['status'=>'succeeded'])->assertRedirect();
        $this->assertSame('sold',$listing->fresh()->status);
        $item=$order->items()->first();
        $this->actingAs($this->seller)->post('/order-items/'.$item->id.'/ship',['courier'=>'Local demo','tracking_number'=>'ABC123'])->assertRedirect();
        $this->actingAs($this->buyer)->post('/order-items/'.$item->id.'/complete')->assertRedirect();
        $this->assertSame('completed',$order->fresh()->status);
        $this->post('/order-items/'.$item->id.'/review',['rating'=>5,'body'=>'Excellent seller'])->assertForbidden();
        $this->assertSame(0,app(ImpactService::class)->totals()['transactions']);
        $this->assertDatabaseCount('environmental_ledgers',1);
    }

    public function test_demo_impact_uses_completed_sample_orders_and_keeps_verified_totals_separate(): void
    {
        config(['retecho.demo_catalog' => true, 'retecho.simulator' => true]);
        $this->seed(\Database\Seeders\DemoSeeder::class);

        $service = app(ImpactService::class);
        $this->assertSame(0, $service->totals()['transactions']);
        $this->assertSame([], $service->leaderboard()->all());

        $this->get('/impact')->assertOk()->assertInertia(fn (\Inertia\Testing\AssertableInertia $page) => $page
            ->where('impactDemo', true)
            ->where('impact.transactions', 1)
            ->where('impact.waste', '1.22')
            ->where('impact.co2', '92.69')
            ->where('breakdown.categories.0.label', 'Laptops')
            ->where('breakdown.months.0.co2', '92.69')
            ->where('impactExample.title', 'AstraBook Air 13')
            ->where('impactExample.batteryHealth', 92));

        $demoBuyer = User::where('username', 'demo_buyer')->firstOrFail();
        $this->assertTrue($service->dashboard($demoBuyer->id)['impactPersonal']);
        $fallback = $service->dashboard($this->buyer->id);
        $this->assertFalse($fallback['impactPersonal']);
        $this->assertSame('92.69', $fallback['impact']['co2']);
    }

    #[DataProvider('failedPayments')]
    public function test_unsuccessful_payments_release_listing(string $outcome): void
    {
        $listing=$this->publish();
        $order=$this->reserve($listing);
        $this->post('/orders/'.$order->id.'/simulate',['status'=>$outcome])->assertRedirect();
        $this->assertSame('active',$listing->fresh()->status);
        $this->assertSame($outcome,$order->payment()->value('status'));
        $this->assertSame(0,app(ImpactService::class)->totals()['transactions']);
    }

    public static function failedPayments(): array { return [['failed'],['cancelled']]; }

    public function test_pending_expiry_releases_listing(): void
    {
        $listing=$this->publish();
        $order=$this->reserve($listing);
        $this->post('/orders/'.$order->id.'/simulate',['status'=>'pending'])->assertRedirect();
        $this->assertSame('reserved',$listing->fresh()->status);
        $this->travel(21)->minutes();
        app(PaymentService::class)->expireReservations();
        $this->assertSame('expired',$order->payment()->value('status'));
        $this->assertSame('active',$listing->fresh()->status);
    }

    public function test_signed_duplicate_webhooks_and_real_eligible_impact(): void
    {
        config(['retecho.payment_gateway'=>'http','retecho.payment_endpoint'=>'https://test-provider.example.test',
            'retecho.payment_token'=>'provider-test-token','retecho.webhook_secret'=>str_repeat('a',40)]);
        $listing=$this->publish();
        $order=$this->reserve($listing,'gateway');
        $payment=$order->payment;
        Http::fake(['https://test-provider.example.test/*'=>Http::response(['reference'=>$payment->reference,
            'currency'=>'IDR','amount'=>(int)$payment->amount,'status'=>'succeeded'])]);
        $body=json_encode(['reference'=>$payment->reference,'event_id'=>'test-event']);
        $timestamp=(string) time();
        $signature=hash_hmac('sha256',"$timestamp.$body",config('retecho.webhook_secret'));
        for($i=0;$i<2;$i++) {
            $this->call('POST','/api/v1/payments/webhook',[],[],[],[
                'CONTENT_TYPE'=>'application/json','HTTP_ACCEPT'=>'application/json',
                'HTTP_X_RETECHO_TIMESTAMP'=>$timestamp,'HTTP_X_RETECHO_SIGNATURE'=>$signature],$body)->assertNoContent();
        }
        $this->assertDatabaseCount('payment_webhook_events',1);
        $item=$order->items()->first();
        $this->actingAs($this->seller)->post('/order-items/'.$item->id.'/ship',['courier'=>'Example','tracking_number'=>'XYZ'])->assertRedirect();
        $this->actingAs($this->buyer)->post('/order-items/'.$item->id.'/complete')->assertRedirect();
        $this->post('/order-items/'.$item->id.'/review',['rating'=>5,'body'=>'Good purchase.'])->assertRedirect();
        $this->assertDatabaseCount('seller_reviews',1);
        $this->assertSame('65.00',app(ImpactService::class)->totals()['co2']);
        $this->assertSame(1,app(ImpactService::class)->totals($this->buyer->id)['bought']);
    }

    public function test_permissions_and_invalid_webhook(): void
    {
        $listing=$this->publish();
        $this->get('/admin')->assertForbidden();
        $this->actingAs($this->buyer)->get('/sell/new')->assertForbidden();
        $this->patch('/sell/'.$listing->id,['title'=>'Changed'])->assertForbidden();
        $other=$this->user('other','seller');
        $this->actingAs($other)->patch('/sell/'.$listing->id,['title'=>'Changed'])->assertForbidden();
        $conversation=Conversation::create(['device_listing_id'=>$listing->id,'seller_id'=>$this->seller->id,'buyer_id'=>$this->buyer->id]);
        $this->get('/messages/'.$conversation->id.'/poll')->assertForbidden();
        $this->post('/messages/'.$conversation->id,['body'=>'Blocked'])->assertForbidden();
        $this->actingAs($this->buyer)->post('/wallet/top-up',['amount'=>20000,'user_id'=>$this->seller->id])->assertRedirect();
        $this->assertSame(20000,$this->buyer->wallet->simulatedBalance());
        $this->assertNull($this->seller->wallet);
        $this->postJson('/api/v1/payments/webhook',['reference'=>'anything'])->assertUnauthorized();
        $this->assertDatabaseEmpty('payment_webhook_events');
    }

    public function test_admin_previews_reference_import_before_publishing_and_moderates_listing(): void
    {
        $listing = $this->publish();
        $admin = $this->user('administrator', 'admin');
        $header = implode(',', \App\Services\ReferenceManager::COLUMNS);
        $valid = 'Import Test,Test Model,import-1,laptop,8,8,128,8:128,ARM64,IMP[0-9]{6},0.281,34.21,https://example.test/reference,'.now()->toDateString();
        $invalid = str_replace(',34.21,', ',0,', $valid);
        $this->actingAs($admin)->get('/admin')->assertOk();
        $this->post('/admin/references/preview', ['csv' => UploadedFile::fake()->createWithContent('hardware.csv', "$header\n$invalid\n")])->assertRedirect();
        $this->post('/admin/references/import', ['attested' => true])->assertSessionHasErrors('csv');
        $this->assertDatabaseCount('device_reference_profiles', 1);
        $this->post('/admin/references/preview', ['csv' => UploadedFile::fake()->createWithContent('hardware.csv', "$header\n$valid\n")])->assertRedirect();
        $this->assertDatabaseCount('device_reference_profiles', 1);
        $this->get('/admin/references')->assertOk();
        $this->post('/admin/references/import', ['attested' => true])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseCount('device_reference_profiles', 2);
        $this->patch('/admin/listings/'.$listing->id, ['status' => 'suspended'])->assertRedirect();
        $this->get('/products/'.$listing->id)->assertNotFound();
        $this->patch('/admin/listings/'.$listing->id, ['status' => 'active'])->assertRedirect();
        $this->get('/products/'.$listing->id)->assertOk();
    }

    public function test_message_history_reports_unread_and_respects_notifications_preference(): void
    {
        $listing = $this->publish();
        $this->seller->profile()->create(['notifications' => false]);
        $this->actingAs($this->buyer)->post('/products/'.$listing->id.'/contact')->assertRedirect();
        $thread = Conversation::firstOrFail();
        $this->post('/messages/'.$thread->id, ['body' => 'Is the charger included?'])->assertRedirect();
        $this->assertDatabaseEmpty('notifications');
        $this->actingAs($this->seller)->getJson('/messages/'.$thread->id.'/poll')->assertOk()
            ->assertJsonPath('messages.0.body', 'Is the charger included?')->assertJsonPath('messages.0.mine', false);
        $this->assertNotNull($thread->messages()->value('read_at'));
        $this->post('/messages/'.$thread->id, ['body' => 'The listing includes a charger.'])->assertRedirect();
        $this->assertSame(1, $this->buyer->unreadNotifications()->count());
        $this->actingAs($this->buyer)->post('/account/notifications/read')->assertRedirect();
        $this->assertSame(0, $this->buyer->unreadNotifications()->count());
    }

    public function test_rate_limits_are_counted_per_action(): void
    {
        for ($i = 0; $i < 8; $i++) $this->getJson('/api/v1/search/suggestions?q=lap')->assertOk();
        $this->post('/login', ['login' => 'buyer', 'password' => 'local-password-123'])->assertRedirect('/');

        $listing = $this->publish();
        $thread = Conversation::create(['device_listing_id' => $listing->id, 'seller_id' => $this->seller->id, 'buyer_id' => $this->buyer->id]);
        $this->actingAs($this->buyer);
        for ($i = 0; $i < 12; $i++) $this->getJson('/messages/'.$thread->id.'/poll')->assertOk();
        $this->reserve($listing);

        auth()->logout();
        for ($i = 0; $i < 7; $i++) $this->post('/login', ['login' => 'buyer', 'password' => 'wrong'])->assertRedirect();
        $this->post('/login', ['login' => 'buyer', 'password' => 'wrong'])->assertTooManyRequests();
    }

    public function test_phone_photos_and_palette_pngs_are_accepted(): void
    {
        $this->submit(['images' => [UploadedFile::fake()->image('phone.jpg', 4032, 3024)]])->assertRedirect('/sell');

        $palette = imagecreate(40, 30);
        imagecolorallocate($palette, 255, 0, 0);
        ob_start();
        imagepng($palette);
        $png = UploadedFile::fake()->createWithContent('palette.png', ob_get_clean());
        $this->submit(['serial' => 'OEM123457', 'images' => [$png]])->assertRedirect('/sell');
    }

    #[DataProvider('photoRotations')]
    public function test_photo_rotation_is_applied(int $orientation, array $red): void
    {
        $image = imagecreatetruecolor(400, 300);
        imagefilledrectangle($image, 0, 0, 100, 100, 0xFF0000);
        ob_start();
        imagejpeg($image);
        $jpeg = ob_get_clean();
        $exif = "Exif\0\0MM\0*\0\0\0\x08\0\x01\x01\x12\0\x03\0\0\0\x01\0".chr($orientation)."\0\0\0\0\0\0";
        $jpeg = substr($jpeg, 0, 2)."\xFF\xE1".pack('n', strlen($exif) + 2).$exif.substr($jpeg, 2);
        $this->submit(['images' => [UploadedFile::fake()->createWithContent('photo.jpg', $jpeg)]])->assertRedirect('/sell');

        $stored = imagecreatefromstring(Storage::disk('local')->get(DeviceListing::firstOrFail()->images()->value('path')));
        $this->assertSame($orientation === 3 ? [400, 300] : [300, 400], [imagesx($stored), imagesy($stored)]);
        $this->assertGreaterThan(200, imagecolorat($stored, ...$red) >> 16 & 0xFF);
    }

    // The red square starts top-left; each entry is where it must land.
    public static function photoRotations(): array { return [[3, [370, 270]], [6, [270, 30]], [8, [30, 370]]]; }

    private function user(string $username,string $role='buyer'): User
    {
        $user=User::create(['name'=>ucfirst($username),'email'=>$username.'@example.test','username'=>$username,'password'=>'local-password-123']);
        $user->forceFill(['role'=>$role,'email_verified_at'=>now()])->save();
        return $user;
    }

    private function submit(array $overrides=[]): TestResponse
    {
        return $this->actingAs($this->seller)->post('/sell',[...[
            'manufacturer'=>'Test OEM','model_identifier'=>'oem-13','serial'=>'OEM123456','battery_health'=>80,
            'ram'=>16,'storage'=>512,'architecture'=>'ARM64','title'=>'Example laptop','description'=>'A laptop in good condition.',
            'condition'=>'good','price'=>300000,'images'=>[UploadedFile::fake()->image('one.png',64,64)],
        ],...$overrides]);
    }

    private function publish(): DeviceListing
    {
        $this->submit()->assertRedirect('/sell');
        return DeviceListing::firstOrFail();
    }

    private function reserve(DeviceListing $listing,string $method='simulator'): Order
    {
        $this->actingAs($this->buyer)->post('/cart/'.$listing->id)->assertRedirect('/cart');
        $this->post('/checkout',['destination'=>'123 Test Street, Jakarta','method'=>$method])->assertRedirect();
        return Order::firstOrFail();
    }
}
