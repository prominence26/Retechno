<?php
namespace App\Services;

use App\Models\AuditLog;
use App\Models\DeviceListing;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Services\Gateway\PaymentGateway;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentService
{
    public function __construct(private ListingService $listings, private WalletService $wallet, private PaymentGateway $gateway) {}

    public function simulatorEnabled(): bool
    {
        return DeploymentPreview::allowsDemo() && (bool) config('retecho.simulator');
    }

    public function simulate(User $buyer, Order $order, string $status): void
    {
        abort_unless($this->simulatorEnabled() && $order->buyer_id === $buyer->id && $order->payment->simulated, 403);
        $this->apply($order->payment, $status, $buyer);
    }

    public function startGateway(Order $order): ?string
    {
        abort_unless($this->gateway->enabled() && ! $order->payment->simulated, 403);
        $payment = $order->payment;
        if ($payment->status !== 'pending' || now()->gte($order->reservation_expires_at)) return null;
        if ($payment->checkout_url) return $payment->checkout_url;
        $result = $this->gateway->initiate($payment);
        if (! is_string($result['provider_reference'] ?? null) || strlen($result['provider_reference']) > 255
            || ! is_string($result['checkout_url'] ?? null) || strlen($result['checkout_url']) > 2048
            || ! filter_var($result['checkout_url'], FILTER_VALIDATE_URL) || ! str_starts_with($result['checkout_url'], 'https://')) {
            throw ValidationException::withMessages(['payment' => 'The gateway provided an invalid checkout response.']);
        }
        Payment::whereKey($payment->id)->where('status', 'pending')->update([
            'provider_reference' => $result['provider_reference'], 'checkout_url' => $result['checkout_url'],
        ]);
        return $payment->fresh()->checkout_url;
    }

    public function verifyGateway(Payment $payment, ?string $event = null): void
    {
        abort_unless(! $payment->simulated && $this->gateway->enabled(), 404);
        $result = $this->gateway->verify($payment);
        if (($result['reference'] ?? null) !== $payment->reference
            || ! is_int($result['amount'] ?? null) || $result['amount'] !== (int) $payment->amount
            || ($result['currency'] ?? null) !== 'IDR' || ! in_array(($result['status'] ?? null), ['pending', 'succeeded', 'failed', 'cancelled', 'refunded'], true)) {
            throw ValidationException::withMessages(['payment' => 'The gateway returned inconsistent transaction data.']);
        }
        $this->apply($payment, $result['status'], null, $event);
    }

    public function expireReservations(): void
    {
        Order::where('status', 'payment_pending')->where('reservation_expires_at', '<=', now())->with('payment')
            ->chunkById(100, function ($orders) {
                foreach ($orders as $order) $this->apply($order->payment, 'expired');
            });
    }

    private function apply(Payment $payment, string $status, ?User $actor = null, ?string $event = null): void
    {
        DB::transaction(function () use ($payment, $status, $actor, $event) {
            $order = Order::lockForUpdate()->findOrFail($payment->order_id);
            $locked = Payment::lockForUpdate()->findOrFail($payment->id);
            if ($event && ! DB::table('payment_webhook_events')->insertOrIgnore(['event_id' => $event,
                'payment_id' => $locked->id, 'status' => $status, 'created_at' => now(), 'updated_at' => now()])) return;
            if ($status === 'pending') return;
            if ($status === 'refunded' && $locked->status === 'succeeded') {
                $locked->update(['status' => 'refunded', 'resolved_at' => now()]);
                AuditLog::record($actor, 'payment.refunded', $locked);
                return;
            }
            if ($locked->status !== 'pending') {
                if (! $locked->simulated && ! in_array($locked->status, ['succeeded', 'refunded'], true) && $status === 'succeeded') {
                    AuditLog::record($actor, 'payment.late_success_requires_reconciliation', $locked);
                }
                return;
            }
            if ($status === 'refunded') return;
            if ($status === 'succeeded' && now()->gte($order->reservation_expires_at)) {
                if (! $locked->simulated) AuditLog::record($actor, 'payment.late_success_requires_reconciliation', $locked);
                $status = 'expired';
            }
            if ($status === 'succeeded' && $locked->provider === 'wallet') $this->wallet->charge($order);
            $locked->update(['status' => $status, 'resolved_at' => now()]);
            $settled = $status === 'succeeded' ? 'paid' : $status;
            $order->update(['status' => $settled]);
            $items = $order->items()->get();
            $order->items()->update(['status' => $settled]);
            $listings = DeviceListing::whereKey($items->pluck('device_listing_id')->all())->orderBy('id')->lockForUpdate()->get();
            foreach ($listings as $listing) {
                $this->listings->status($listing, $status === 'succeeded' ? 'sold' : 'active', $actor,
                    $status === 'succeeded' ? ($locked->simulated ? 'simulated' : 'platform') : null);
            }
            AuditLog::record($actor, 'payment.'.$status, $locked);
        }, 3);
    }
}
