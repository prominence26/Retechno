<?php
namespace App\Services\Gateway;

use App\Models\Payment;

class DisabledGateway implements PaymentGateway
{
    public function enabled(): bool { return false; }
    public function initiate(Payment $payment): array { throw new \LogicException('Real payments are disabled.'); }
    public function verify(Payment $payment): array { throw new \LogicException('Real payments are disabled.'); }
    public function authenticate(string $body, string $timestamp, string $signature): bool { return false; }
}
