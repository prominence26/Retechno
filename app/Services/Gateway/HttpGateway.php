<?php
namespace App\Services\Gateway;

use App\Models\Payment;
use Illuminate\Support\Facades\Http;

class HttpGateway implements PaymentGateway
{
    public function enabled(): bool { return true; }

    public function initiate(Payment $payment): array
    {
        return $this->client()->withHeaders(['Idempotency-Key' => $payment->reference])->post('/payments', [
            'reference' => $payment->reference, 'amount' => $payment->amount, 'currency' => 'IDR',
        ])->throw()->json();
    }

    public function verify(Payment $payment): array
    {
        return $this->client()->get('/payments/'.rawurlencode($payment->reference))->throw()->json();
    }

    public function authenticate(string $body, string $timestamp, string $signature): bool
    {
        if (! ctype_digit($timestamp) || abs(time() - (int) $timestamp) > 300) return false;
        return hash_equals(hash_hmac('sha256', "$timestamp.$body", config('retecho.webhook_secret')), $signature);
    }

    private function client()
    {
        return Http::baseUrl(rtrim(config('retecho.payment_endpoint'), '/'))->acceptJson()->asJson()
            ->withToken(config('retecho.payment_token'))->timeout(10)->withoutRedirecting();
    }
}
