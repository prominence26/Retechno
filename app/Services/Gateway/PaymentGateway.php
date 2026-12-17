<?php
namespace App\Services\Gateway;

use App\Models\Payment;

interface PaymentGateway
{
    public function enabled(): bool;
    public function initiate(Payment $payment): array;
    public function verify(Payment $payment): array;
    public function authenticate(string $body, string $timestamp, string $signature): bool;
}
