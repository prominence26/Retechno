<?php
namespace App\Services;

use App\Models\User;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

class PhoneVerification
{
    public function testInbox(): bool
    {
        return app()->environment('local', 'testing') && (bool) config('retecho.otp_test_inbox');
    }

    public function available(): bool
    {
        return $this->testInbox() || (str_starts_with((string) config('retecho.sms_endpoint'), 'https://') && config('retecho.sms_token'));
    }

    public function send(User $user, string $phone, Session $session): void
    {
        if (! $this->available()) {
            throw ValidationException::withMessages(['phone' => 'SMS delivery is unavailable.']);
        }
        $code = DB::transaction(function () use ($user, $phone) {
            $account = User::lockForUpdate()->findOrFail($user->id);
            $prior = DB::table('otp_challenges')->where('user_id', $user->id)->first();
            if ($prior && now()->subMinute()->lt($prior->sent_at)) {
                throw ValidationException::withMessages(['phone' => 'Wait one minute before requesting a new code.']);
            }
            $code = str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT);
            $nonce = bin2hex(random_bytes(32));
            if (! $this->testInbox()) {
                try {
                    $sent = Http::withToken(config('retecho.sms_token'))->timeout(8)->withoutRedirecting()
                        ->post(config('retecho.sms_endpoint'), ['to' => $phone, 'message' => "Retecho verification code: $code"])->successful();
                } catch (\Illuminate\Http\Client\ConnectionException) {
                    $sent = false;
                }
                if (! $sent) throw ValidationException::withMessages(['phone' => 'SMS delivery failed. Try again later.']);
            }
            $account->forceFill(['phone' => $phone, 'phone_verified_at' => null])->save();
            DB::table('otp_challenges')->updateOrInsert(['user_id' => $account->id], ['nonce' => $nonce,
                'digest' => $this->digest($account, $nonce, $code), 'attempts' => 0,
                'expires_at' => now()->addMinutes(5), 'sent_at' => now()]);
            return $code;
        });
        if ($this->testInbox()) $session->put('otp_test_code', $code);
    }

    public function confirm(User $user, string $code): void
    {
        $verified = DB::transaction(function () use ($user, $code) {
            $account = User::lockForUpdate()->findOrFail($user->id);
            $challenge = DB::table('otp_challenges')->where('user_id', $user->id);
            $data = $challenge->first();
            if (! $data || $data->attempts >= 5 || now()->gte($data->expires_at)) return false;
            $challenge->increment('attempts');
            if (! hash_equals($data->digest, $this->digest($account, $data->nonce, $code))) return false;
            $account->forceFill(['phone_verified_at' => now()])->save();
            $challenge->delete();
            return true;
        });
        if (! $verified) throw ValidationException::withMessages(['code' => 'Invalid or expired code. Request a new one if needed.']);
    }

    private function digest(User $user, string $nonce, string $code): string
    {
        return hash_hmac('sha256', "$user->id|$nonce|$code", config('app.key'));
    }
}
