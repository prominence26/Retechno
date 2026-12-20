<?php
namespace App\Http\Controllers;

use App\Http\Resources\ListingResource;
use App\Models\Cart;
use App\Models\DeviceListing;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Services\Gateway\PaymentGateway;
use App\Services\OrderService;
use App\Services\PaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class TradeController
{
    public function cart(Request $request, PaymentGateway $gateway)
    {
        $user = $request->user();
        $cart = $user->cart;
        $items = $cart?->listings()->with('reference.device.brand', 'seller', 'images', 'ledger', 'category')->get() ?? collect();
        $storedAddress = DB::table('addresses')->where('user_id', $user->id)->value('destination');
        $available = DeviceListing::publiclyAvailable()->whereKey($items->pluck('id')->all())->pluck('id');
        return Inertia::render('Trade', ['section' => 'cart', 'products' => ListingResource::collection($items)->resolve(),
            'availableIds' => $available, 'gateway' => $gateway->enabled(), 'total' => $items->sum('price'),
            'preferredMethod' => DB::table('payment_methods')->where('user_id', $user->id)->latest('updated_at')->value('kind'),
            'destination' => $storedAddress ? decrypt($storedAddress) : null]);
    }

    public function add(Request $request, int $listing)
    {
        $user = $request->user();
        $product = DeviceListing::publiclyAvailable()->findOrFail($listing);
        abort_if($product->seller_id === $user->id, 403);
        DB::transaction(function () use ($user, $product) {
            $cart = Cart::firstOrCreate(['user_id' => $user->id]);
            $cart = Cart::lockForUpdate()->findOrFail($cart->id);
            if ($cart->listings()->count() >= 20 && ! $cart->listings()->whereKey($product->id)->exists()) {
                throw \Illuminate\Validation\ValidationException::withMessages(['cart' => 'The cart can hold up to 20 items.']);
            }
            $cart->listings()->syncWithoutDetaching([$product->id]);
        });
        return redirect('/cart')->with('success', 'Added to your cart.');
    }

    public function remove(Request $request, int $listing)
    {
        DB::transaction(function () use ($request, $listing) {
            Cart::where('user_id', $request->user()->id)->lockForUpdate()->first()?->listings()->detach($listing);
        });
        return back();
    }

    public function checkout(Request $request, OrderService $orders)
    {
        $data = $request->validate(['destination' => 'required|string|min:12|max:1500', 'method' => 'required|in:simulator,wallet,gateway',
            'remember_address' => 'boolean']);
        $order = $orders->checkout($request->user(), $data['destination'], $data['method']);
        if ($data['remember_address'] ?? false) {
            DB::table('addresses')->upsert([['user_id' => $request->user()->id,
                'destination' => encrypt($data['destination']), 'created_at' => now(), 'updated_at' => now()]],
                ['user_id'], ['destination', 'updated_at']);
        }
        return redirect('/orders/'.$order->id)->with('success', 'Order created. Complete payment to confirm it.');
    }

    public function orders(Request $request)
    {
        $user = $request->user();
        $sales = $request->boolean('sales') && $user->role === 'seller';
        $query = Order::query()->with('payment');
        if ($sales) $query->whereHas('items', fn ($items) => $items->where('seller_id', $user->id));
        else $query->where('buyer_id', $user->id);
        $orders = $query->latest('id')->paginate(20)->withQueryString()->through(function ($order) use ($sales, $user) {
            return ['id' => $order->id, 'status' => $order->status, 'simulated' => $order->payment->simulated,
                'total' => $sales ? $order->items()->where('seller_id', $user->id)->sum('price') : $order->total,
                'created_at' => $order->created_at->toDateString()];
        });
        return Inertia::render('Trade', ['section' => 'orders', 'orders' => $orders, 'sales' => $sales]);
    }

    public function show(Request $request, Order $order)
    {
        Gate::authorize('view', $order);
        $buyer = $request->user()->id === $order->buyer_id;
        $items = $order->items()->when(! $buyer, fn ($items) => $items->where('seller_id', $request->user()->id))
            ->with('listing:id,title,demo', 'shipment', 'review')->get();
        return Inertia::render('Trade', ['section' => 'order', 'buyer' => $buyer, 'order' => [
            'id' => $order->id, 'status' => $order->status, 'total' => $buyer ? $order->total : $items->sum('price'),
            'created_at' => $order->created_at->toDateString(), 'destination' => $buyer || $items->contains(fn ($item) =>
                in_array($item->status, ['paid', 'shipped', 'completed'], true)) ? $order->destination : null,
            'payment' => $order->payment->only('reference', 'status', 'simulated', 'provider'),
            'items' => $items->map(fn ($item) => ['id' => $item->id, 'status' => $item->status, 'title' => $item->listing->title,
                'price' => $item->price, 'shipment' => $item->shipment?->only('courier', 'tracking_number'),
                'reviewable' => $buyer && ! $item->review && ! $item->listing->demo && $item->status === 'completed'
                    && $order->payment->status === 'succeeded' && ! $order->payment->simulated]),
        ]]);
    }

    public function simulate(Request $request, Order $order, PaymentService $payments)
    {
        $data = $request->validate(['status' => 'required|in:pending,succeeded,failed,cancelled']);
        $payments->simulate($request->user(), $order, $data['status']);
        return back()->with('success', 'Test payment updated.');
    }

    public function gateway(Request $request, Order $order, PaymentService $payments)
    {
        abort_unless($order->buyer_id === $request->user()->id, 403);
        $url = $payments->startGateway($order);
        return $url ? Inertia::location($url) : back()->with('error', 'This payment cannot be started.');
    }

    public function verify(Request $request, Order $order, PaymentService $payments)
    {
        abort_unless($order->buyer_id === $request->user()->id, 403);
        $payments->verifyGateway($order->payment);
        return back();
    }

    public function webhook(Request $request, PaymentGateway $gateway, PaymentService $payments)
    {
        abort_unless($gateway->authenticate($request->getContent(), (string) $request->header('X-Retecho-Timestamp'),
            (string) $request->header('X-Retecho-Signature')), 401);
        $data = $request->validate(['reference' => 'required|uuid', 'event_id' => 'required|string|max:200']);
        if (! DB::table('payment_webhook_events')->where('event_id', $data['event_id'])->exists()) {
            $payments->verifyGateway(Payment::where('reference', $data['reference'])->firstOrFail(), $data['event_id']);
        }
        return response()->noContent();
    }

    public function ship(Request $request, OrderItem $item, OrderService $orders)
    {
        abort_unless($item->seller_id === $request->user()->id, 403);
        $orders->ship($request->user(), $item, $request->validate(['courier' => 'required|string|max:100', 'tracking_number' => 'required|string|max:100']));
        return back()->with('success', 'Shipment saved.');
    }

    public function complete(Request $request, OrderItem $item, OrderService $orders)
    {
        $orders->complete($request->user(), $item);
        return back()->with('success', 'Delivery confirmed.');
    }

    public function review(Request $request, OrderItem $item, OrderService $orders)
    {
        $orders->review($request->user(), $item, $request->validate(['rating' => 'required|integer|between:1,5', 'body' => 'required|string|max:2000']));
        return back()->with('success', 'Review published.');
    }
}
