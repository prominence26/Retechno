<?php

namespace Tests\Feature;

use App\Models\DeviceCategory;
use App\Models\DeviceListing;
use App\Models\DeviceModel;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MarketplaceTest extends TestCase
{
    use RefreshDatabase;

    private User $seller;

    private User $buyer;

    private DeviceModel $deviceModel;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');

        $this->seller = $this->createUser('seller', 'seller');
        $this->buyer = $this->createUser('buyer', 'buyer');

        $category = DeviceCategory::create(['name' => 'Laptops']);
        $this->deviceModel = $category->deviceModels()->create(['brand' => 'Astra', 'name' => 'Air 13']);
        $this->deviceModel->referenceProfile()->create([
            'ram_options' => [8, 16],
            'storage_options' => [256, 512],
            'architecture' => 'ARM64',
            'mass_kg' => 2,
            'carbon_kg' => 100,
        ]);
    }

    public function test_a_visitor_can_register_log_out_and_log_in(): void
    {
        $this->post('/register', [
            'name' => 'New Member',
            'username' => 'new_member',
            'email' => 'new@retechno.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'admin',
        ])->assertRedirect('/home');

        $this->assertSame('buyer', User::where('email', 'new@retechno.test')->first()->role);

        $this->post('/logout');
        $this->assertGuest();

        $this->post('/login', ['email' => 'new@retechno.test', 'password' => 'password123'])->assertRedirect('/home');
        $this->assertAuthenticated();
    }

    public function test_guests_are_sent_to_login(): void
    {
        foreach (['/home', '/listings/create', '/cart-items', '/orders', '/conversations', '/admin'] as $url) {
            $this->get($url)->assertRedirect('/login');
        }
    }

    public function test_buyers_cannot_open_seller_or_admin_pages(): void
    {
        $this->actingAs($this->buyer);

        foreach (['/listings/create', '/orders/sales', '/admin', '/admin/users'] as $url) {
            $this->get($url)->assertRedirect('/home')->assertSessionHas('status');
        }
    }

    public function test_a_buyer_can_become_a_seller(): void
    {
        $this->actingAs($this->buyer)->post('/sellers')->assertRedirect('/listings/create');
        $this->assertSame('seller', $this->buyer->fresh()->role);
    }

    public function test_a_suspended_user_is_logged_out(): void
    {
        $this->buyer->suspended_at = now();
        $this->buyer->save();

        $this->actingAs($this->buyer)->get('/home')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_a_seller_can_create_edit_and_delete_a_listing(): void
    {
        $this->actingAs($this->seller);

        $this->post('/listings', $this->listingForm())->assertSessionHasNoErrors();
        $listing = DeviceListing::first();
        $this->assertSame($this->seller->id, $listing->seller_id);
        Storage::disk('public')->assertExists($listing->images->first()->path);
        $oldPhoto = $listing->images->first()->path;

        $this->put("/listings/{$listing->id}", $this->listingForm(['title' => 'New title']))->assertSessionHasNoErrors();
        $this->assertSame('New title', $listing->fresh()->title);
        Storage::disk('public')->assertMissing($oldPhoto);

        $this->delete("/listings/{$listing->id}")->assertRedirect('/listings/mine');
        $this->assertSoftDeleted($listing);
    }

    public function test_a_seller_cannot_change_the_listing_of_another_seller(): void
    {
        $listing = $this->createListing();
        $this->actingAs($this->createUser('seller2', 'seller'));

        $this->get("/listings/{$listing->id}/edit")->assertForbidden();
        $this->put("/listings/{$listing->id}", $this->listingForm())->assertForbidden();
        $this->delete("/listings/{$listing->id}")->assertForbidden();
    }

    public function test_invalid_input_returns_errors(): void
    {
        $this->actingAs($this->seller)
            ->post('/listings', $this->listingForm(['title' => '', 'price' => 'free', 'images' => []]))
            ->assertSessionHasErrors(['title', 'price', 'images']);

        $this->assertSame(0, DeviceListing::count());
    }

    public function test_the_validation_engine_rejects_specs_that_do_not_match(): void
    {
        $this->actingAs($this->seller);
        $wrongSpecs = ['ram' => 12, 'storage' => 1024, 'architecture' => 'x86-64'];

        $this->post('/listings', $this->listingForm($wrongSpecs))->assertSessionHasErrors(['ram', 'storage', 'architecture']);
        $this->assertSame(0, DeviceListing::count());

        $listing = $this->createListing();
        $this->put("/listings/{$listing->id}", $this->listingForm(['ram' => 12]))->assertSessionHasErrors('ram');
    }

    public function test_the_green_impact_formula(): void
    {
        $listing = $this->createListing(['battery_health' => 80]);

        $this->assertEqualsWithDelta(1.9, $listing->waste_kg, 0.0001); // 2 kg x 0.95
        $this->assertEqualsWithDelta(52, $listing->co2_kg, 0.0001); // 100 kg x 0.65 x 80%
    }

    public function test_an_order_goes_from_checkout_to_review(): void
    {
        $listing = $this->createListing();
        $otherListing = $this->createListing(['seller_id' => $this->createUser('seller2', 'seller')->id]);

        $this->actingAs($this->buyer);
        $this->post("/cart-items/{$listing->id}");
        $this->post("/cart-items/{$otherListing->id}");
        $this->post('/orders', ['address' => ''])->assertSessionHasErrors('address');
        $this->post('/orders', ['address' => 'Jl. Contoh 12, Jakarta'])->assertRedirect('/orders');

        $this->assertSame(2, Order::count()); // one order per seller
        $this->assertSame('sold', $listing->fresh()->status);
        $this->assertSame(0, $this->buyer->cartListings()->count());

        $order = Order::where('seller_id', $this->seller->id)->first();
        $this->put("/orders/{$order->id}/ship", ['courier' => 'JNE', 'tracking_number' => '1'])->assertRedirect('/home');

        $this->actingAs($this->seller)->put("/orders/{$order->id}/ship", ['courier' => 'JNE', 'tracking_number' => '1']);
        $this->assertSame('shipped', $order->fresh()->status);

        $this->actingAs($this->buyer)->put("/orders/{$order->id}/complete");
        $this->assertSame('completed', $order->fresh()->status);

        $this->post("/orders/{$order->id}/reviews", ['rating' => 5, 'body' => 'Great']);
        $this->assertSame(1, $this->seller->reviews()->count());
    }

    public function test_a_sold_device_cannot_be_bought_again(): void
    {
        $listing = $this->createListing();
        $secondBuyer = $this->createUser('buyer2', 'buyer');
        $this->buyer->cartListings()->attach($listing);
        $secondBuyer->cartListings()->attach($listing);

        $this->actingAs($this->buyer)->post('/orders', ['address' => 'Jl. Contoh 12, Jakarta']);
        $this->actingAs($secondBuyer)->post('/orders', ['address' => 'Jl. Contoh 99, Jakarta'])
            ->assertRedirect('/cart-items')
            ->assertSessionHas('status');

        $this->assertSame(1, Order::count());
    }

    public function test_users_cannot_read_the_orders_or_messages_of_others(): void
    {
        $listing = $this->createListing();
        $this->buyer->cartListings()->attach($listing);
        $this->actingAs($this->buyer)->post('/orders', ['address' => 'Jl. Contoh 12, Jakarta']);
        $this->post("/listings/{$listing->id}/conversations")->assertRedirect('/conversations/1');
        $this->post('/conversations/1/messages', ['body' => 'Hello'])->assertSessionHasNoErrors();

        $this->actingAs($this->createUser('stranger', 'buyer'));
        $this->get('/orders/'.Order::first()->id)->assertForbidden();
        $this->get('/conversations/1')->assertForbidden();
        $this->post('/conversations/1/messages', ['body' => 'Hi'])->assertForbidden();
    }

    public function test_missing_records_give_a_404(): void
    {
        $this->get('/listings/999')->assertNotFound();
        $this->get('/listings/abc')->assertNotFound();
        $this->get('/no-such-page')->assertNotFound();
    }

    private function createUser(string $username, string $role): User
    {
        $user = new User();
        $user->name = ucfirst($username);
        $user->username = $username;
        $user->email = $username.'@retechno.test';
        $user->password = 'password123';
        $user->role = $role;
        $user->save();

        return $user;
    }

    private function listingForm(array $changes = []): array
    {
        return array_merge([
            'device_model_id' => $this->deviceModel->id,
            'title' => 'Used laptop',
            'description' => 'Works well.',
            'condition' => 'good',
            'price' => 3000000,
            'ram' => 16,
            'storage' => 512,
            'architecture' => 'ARM64',
            'battery_health' => 90,
            'images' => [UploadedFile::fake()->image('laptop.jpg')],
        ], $changes);
    }

    private function createListing(array $changes = []): DeviceListing
    {
        $columns = array_merge($this->listingForm(), ['seller_id' => $this->seller->id], $changes);
        unset($columns['images']);

        return DeviceListing::create($columns);
    }
}
