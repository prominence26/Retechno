<?php
namespace App\Services;

use App\Models\AuditLog;
use App\Models\Cart;
use App\Models\DeviceListing;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\Services\Gateway\PaymentGateway;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public function __construct(private ListingService $listings, private PaymentGateway $gateway) {}

    public function checkout(User $buyer, string $destination, string $method): Order
    {
        return DB::transaction(function () use ($buyer, $destination, $method) {
            $cart = Cart::where('user_id', $buyer->id)->lockForUpdate()->first();
            $ids = $cart ? $cart->listings()->pluck('device_listings.id') : collect();
            $listings = DeviceListing::publiclyAvailable()->whereKey($ids->all())->where('seller_id', '!=', $buyer->id)
                ->orderBy('device_listings.id')->lockForUpdate()->get();
            if ($listings->isEmpty() || $listings->count() !== $ids->count()) {
                throw ValidationException::withMessages(['cart' => 'An item is unavailable. Update your cart before checkout.']);
            }
            $simulated = $method !== 'gateway';
            if ($simulated ? ! app(PaymentService::class)->simulatorEnabled()
                : (! $this->gateway->enabled() || $listings->contains('demo', true) || $buyer->demo)) {
                throw ValidationException::withMessages(['payment' => 'That payment method is unavailable.']);
            }
            $order = Order::create(['buyer_id' => $buyer->id, 'status' => 'payment_pending',
                'total' => $listings->sum('price'), 'destination' => $destination, 'reservation_expires_at' => now()->addMinutes(20)]);
            foreach ($listings as $listing) {
                $this->listings->status($listing, 'reserved', $buyer);
                $order->items()->create(['device_listing_id' => $listing->id, 'seller_id' => $listing->seller_id,
                    'price' => $listing->price, 'status' => 'payment_pending']);
            }
            $order->payment()->create(['reference' => (string) Str::uuid(), 'provider' => $method,
                'amount' => $order->total, 'status' => 'pending', 'simulated' => $simulated]);
            $cart->listings()->detach($ids);
            return $order;
        }, 3);
    }

    public function ship(User $seller, OrderItem $item, array $details): void
    {
        DB::transaction(function () use ($seller, $item, $details) {
            $order = Order::lockForUpdate()->findOrFail($item->order_id);
            $item = OrderItem::lockForUpdate()->findOrFail($item->id);
            abort_unless($item->seller_id === $seller->id, 403);
            if (! in_array($item->status, ['paid', 'shipped'], true)) {
                throw ValidationException::withMessages(['shipment' => 'This item cannot be shipped.']);
            }
            $item->shipment()->updateOrCreate(['order_item_id' => $item->id], $details);
            $item->update(['status' => 'shipped']);
            if (! $order->items()->where('status', 'paid')->exists()) $order->update(['status' => 'shipped']);
            User::findOrFail($order->buyer_id)->notify(new \App\Notifications\MarketplaceActivity('Shipment details updated', '/orders/'.$order->id));
            AuditLog::record($seller, 'order_item.shipped', $item);
        });
    }

    public function complete(User $buyer, OrderItem $item): void
    {
        DB::transaction(function () use ($buyer, $item) {
            $order = Order::lockForUpdate()->findOrFail($item->order_id);
            abort_unless($order->buyer_id === $buyer->id, 403);
            $item = OrderItem::lockForUpdate()->findOrFail($item->id);
            if ($item->status === 'completed') return;
            if ($item->status !== 'shipped') throw ValidationException::withMessages(['order' => 'Only shipped items can be completed.']);
            $item->update(['status' => 'completed', 'completed_at' => now()]);
            if (! $order->items()->where('status', '!=', 'completed')->exists()) $order->update(['status' => 'completed']);
            AuditLog::record($buyer, 'order_item.completed', $item);
        });
    }

    public function review(User $buyer, OrderItem $item, array $data): void
    {
        DB::transaction(function () use ($buyer, $item, $data) {
            $order = Order::lockForUpdate()->findOrFail($item->order_id);
            abort_unless($order->buyer_id === $buyer->id, 403);
            abort_unless($item->fresh()->status === 'completed' && ! $order->payment->simulated
                && $order->payment->status === 'succeeded' && ! $item->listing->demo, 403);
            $item->review()->firstOrCreate(['order_item_id' => $item->id], [...$data, 'seller_id' => $item->seller_id, 'buyer_id' => $buyer->id]);
        });
    }
}
