<?php
namespace App\Services;

use App\Models\Order;
use App\Models\User;
use App\Models\WalletAccount;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class WalletService
{
    public function topUp(User $user, int $amount): void
    {
        DB::transaction(function () use ($user, $amount) {
            $account = $this->locked($user->id);
            $account->transactions()->create(['amount' => $amount, 'kind' => 'top_up', 'status' => 'posted', 'simulated' => true]);
        });
    }

    // Called by PaymentService inside the transaction that locks the order.
    public function charge(Order $order): void
    {
        $wallet = $this->locked($order->buyer_id);
        if ($wallet->simulatedBalance() < $order->total) {
            throw ValidationException::withMessages(['payment' => 'The simulated wallet balance is too low.']);
        }
        $wallet->transactions()->create(['amount' => -$order->total, 'kind' => 'purchase',
            'status' => 'posted', 'simulated' => true, 'order_id' => $order->id]);
    }

    private function locked(int $userId): WalletAccount
    {
        User::lockForUpdate()->findOrFail($userId);
        $wallet = WalletAccount::firstOrCreate(['user_id' => $userId]);
        return WalletAccount::lockForUpdate()->findOrFail($wallet->id);
    }
}
