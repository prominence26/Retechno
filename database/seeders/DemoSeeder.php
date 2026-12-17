<?php
namespace Database\Seeders;

use App\Models\{Conversation, DeviceBrand, DeviceCategory, DeviceModel, DeviceReferenceProfile, HardwareReferenceSource, User};
use App\Services\{ListingService, OrderService, PaymentService, WalletService};
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! \App\Services\DeploymentPreview::catalog() || ! config('retecho.simulator')) {
            throw new \RuntimeException('Enable the demo catalog and simulator in an allowed demo environment.');
        }
        $this->call(DatabaseSeeder::class);
        if (User::where('username', 'demo_buyer')->exists()) return;
        DB::transaction(function () {
            $buyer = $this->user('Ari Santoso', 'demo_buyer', 'buyer');
            $seller = $this->user('Studio Sirkular', 'demo_seller', 'seller');
            $other = $this->user('Suku Cadang Lab', 'demo_parts', 'seller');
            $catalog = [
                ['laptop','AstraBook Air 13','Astra','Air 13','excellent',6450000,16,512,'ARM64','1.28','155',92,$seller],
                ['smartphone','Orbit Phone Pro','Orbit','Pro','like_new',3990000,8,256,'ARM64','0.21','61',96,$seller],
                ['battery','VoltCell Replacement Battery','VoltCell','V5','good',245000,0,0,'N/A','0.06','6',91,$other],
                ['camera','Optix Dual Camera Module','Optix','Dual 12','excellent',385000,0,0,'N/A','0.02','4',100,$other],
                ['lcd','Orbit OLED Display Assembly','Orbit','Display 6','excellent',680000,0,0,'N/A','0.08','9',100,$other],
                ['back-cover','Orbit Pro Back Cover','Orbit','Cover Pro','good',159000,0,0,'N/A','0.03','3',100,$other],
                ['tablet','SlatePad Mini 8','Slate','Mini 8','good',2450000,4,128,'ARM64','0.34','54',86,$seller],
                ['other-electronics','CircuitLab Logic Board','CircuitLab','Logic X','for_parts',180000,4,64,'ARM64','0.15','14',75,$other],
            ];
            $source = HardwareReferenceSource::create(['url' => 'https://example.invalid/retecho-demo',
                'verified_on' => now()->toDateString(), 'demo' => true]);
            $last = null;
            foreach (array_reverse($catalog, true) as $i => [$slug,$title,$brandName,$modelName,$condition,$price,$ram,$storage,$architecture,$mass,$carbon,$health,$owner]) {
                $brand = DeviceBrand::firstOrCreate(['name' => $brandName]);
                $identifier = 'demo-'.$slug;
                $model = DeviceModel::create(['identifier' => $identifier, 'name' => $modelName, 'device_brand_id' => $brand->id,
                    'device_category_id' => DeviceCategory::where('slug', $slug)->value('id')]);
                $profile = DeviceReferenceProfile::create(['device_model_id' => $model->id, 'hardware_reference_source_id' => $source->id,
                    'max_ram' => $ram, 'ram_options' => [$ram], 'storage_options' => [$storage], 'architecture' => $architecture,
                    'serial_pattern' => 'DEMO-'.strtoupper($slug).'-[0-9]{4}', 'mass_kg' => $mass, 'carbon_kg' => $carbon, 'demo' => true]);
                $data = ['model_identifier' => $identifier, 'manufacturer' => $brandName,
                    'serial' => 'DEMO-'.strtoupper($slug).'-0001','ram' => $ram, 'storage' => $storage,'architecture' => $architecture,
                    'battery_health' => $health, 'price' => $price, 'condition' => $condition, 'title' => $title,
                    'description' => 'An illustrative refurbished '.$modelName.' listing for exploring Retecho’s hardware checks and checkout. The device, reference measurements, and photography are demonstration material.'];
                $listing = app(ListingService::class)->create($owner, $data, ['demo/'.$slug.'.jpg'], true);
                $listing->update(['featured' => $i < 4]);
                if ($slug === 'laptop') $last = [$data,$owner,$listing];
            }
            [$data,$owner,$listing] = $last;
            $thread = Conversation::create(['device_listing_id' => $listing->id, 'seller_id' => $owner->id, 'buyer_id' => $buyer->id, 'status' => 'in_progress']);
            $thread->messages()->create(['sender_id' => $buyer->id, 'body' => 'Hi! Is there a photo of the keyboard and ports?']);
            $thread->messages()->create(['sender_id' => $owner->id, 'body' => 'Hi Ari! I can share details about the keyboard and ports here.']);
            $data['serial'] = 'DEMO-LAPTOP-0002';
            $historical = app(ListingService::class)->create($owner, $data, ['demo/laptop.jpg'], true);
            $buyer->cart()->create()->listings()->attach($historical->id);
            app(WalletService::class)->topUp($buyer, 1000000);
            $order = app(OrderService::class)->checkout($buyer, 'Demo address, Jakarta 10110', 'simulator');
            app(PaymentService::class)->simulate($buyer, $order, 'succeeded');
            $item = $order->items()->firstOrFail();
            app(OrderService::class)->ship($owner, $item, ['courier' => 'Demo courier', 'tracking_number' => 'DEMO-001']);
            app(OrderService::class)->complete($buyer, $item);
        });
    }

    private function user(string $name, string $username, string $role): User
    {
        $user = User::create(['name' => $name, 'username' => $username, 'email' => $username.'@example.test', 'password' => 'Retecho-demo-only-2026']);
        $user->forceFill(['role' => $role, 'demo' => true, 'email_verified_at' => now()])->save();
        $user->profile()->create(['bio' => $role === 'seller' ? 'Demonstration seller for the Retecho catalog.' : null]);
        return $user;
    }
}
