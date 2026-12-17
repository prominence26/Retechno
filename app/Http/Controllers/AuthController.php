<?php
namespace App\Http\Controllers;

use App\Models\User;
use App\Services\DeploymentPreview;
use App\Services\PhoneVerification;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Events\Verified;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Laravel\Socialite\Facades\Socialite;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class AuthController
{
    public function loginPage() { return Inertia::render('Auth', ['mode' => 'login', 'social' => $this->providers()]); }
    public function registerPage() { return Inertia::render('Auth', ['mode' => 'register']); }
    public function forgotPage() { return Inertia::render('Auth', ['mode' => 'forgot']); }
    public function verifyPage()
    {
        return Inertia::render('Auth', ['mode' => 'verify', 'verificationMailAvailable' => $this->verificationMailAvailable()]);
    }
    public function resetPage(Request $request, string $token) { return Inertia::render('Auth', ['mode' => 'reset', 'token' => $token, 'email' => $request->query('email', '')]); }

    public function login(Request $request)
    {
        $data = $request->validate(['login' => 'required|string|max:254', 'password' => 'required|string|max:255', 'remember' => 'boolean']);
        $id = Str::lower(trim($data['login']));
        $field = str_contains($id, '@') ? 'email' : 'username';
        if (! Auth::attempt([$field => $id, 'password' => $data['password'], 'suspended_at' => null], $data['remember'] ?? false)) {
            throw ValidationException::withMessages(['login' => 'The credentials could not be verified.']);
        }
        $request->session()->regenerate();
        return redirect()->intended('/');
    }

    public function register(Request $request)
    {
        $request->merge(['username' => Str::lower($request->string('username')->trim()->toString()), 'email' => Str::lower($request->string('email')->trim()->toString())]);
        $data = $request->validate([
            'name' => 'required|string|max:100', 'username' => 'required|alpha_dash:ascii|min:3|max:40|unique:users',
            'email' => 'required|email|max:254|unique:users', 'password' => ['required', 'confirmed', 'max:128', PasswordRule::min(10)],
            'role' => 'required|in:buyer,seller',
        ]);
        $user = DB::transaction(function () use ($data) {
            $user = new User($data);
            $user->role = $data['role'];
            $user->save();
            $user->profile()->create();
            return $user;
        });
        Auth::login($user);
        $request->session()->regenerate();

        try {
            event(new Registered($user));
        } catch (TransportExceptionInterface $exception) {
            report($exception);
            return redirect('/verify-email')->with('error', 'Your account was created. Email delivery failed. Try resending the verification email.');
        }

        return redirect('/verify-email');
    }

    public function forgot(Request $request)
    {
        $request->merge(['email' => Str::lower($request->string('email')->trim()->toString())]);
        Password::sendResetLink($request->validate(['email' => 'required|email|max:254']));
        return back()->with('success', 'If an account matches, a password reset link will be sent.');
    }

    public function reset(Request $request)
    {
        $data = $request->validate(['token' => 'required|string', 'email' => 'required|email',
            'password' => ['required', 'confirmed', 'max:128', PasswordRule::min(10)]]);
        $status = Password::reset($data, function (User $user, string $password) {
            $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
            DB::table('sessions')->where('user_id', $user->id)->delete();
            event(new \Illuminate\Auth\Events\PasswordReset($user));
        });
        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => __($status)]);
        }
        return redirect('/login')->with('success', 'Password reset.');
    }

    public function verify(EmailVerificationRequest $request)
    {
        if ($request->user()->markEmailAsVerified()) {
            event(new Verified($request->user()));
        }
        return redirect(config('retecho.require_otp') ? '/verify-phone' : '/')->with('success', 'Email verified.');
    }

    public function resend(Request $request)
    {
        if (! $this->verificationMailAvailable()) {
            return back()->with('error', 'Verification email delivery is unavailable on this preview.');
        }
        if (! $request->user()->hasVerifiedEmail()) {
            try {
                $request->user()->sendEmailVerificationNotification();
            } catch (TransportExceptionInterface $exception) {
                report($exception);
                return back()->with('error', 'Email delivery failed. Try again shortly.');
            }
        }
        return back()->with('success', 'Verification email requested.');
    }

    private function verificationMailAvailable(): bool
    {
        return ! DeploymentPreview::hosted() || ! in_array(config('mail.default'), ['array', 'log'], true);
    }

    public function phonePage(Request $request, PhoneVerification $verification)
    {
        return Inertia::render('Auth', ['mode' => 'phone', 'available' => $verification->available(),
            'verified' => (bool) $request->user()->phone_verified_at,
            'testCode' => $verification->testInbox() ? $request->session()->get('otp_test_code') : null]);
    }

    public function sendCode(Request $request, PhoneVerification $verification)
    {
        $data = $request->validate(['phone' => ['required', 'regex:/^\+[1-9][0-9]{7,14}$/D']]);
        $verification->send($request->user(), $data['phone'], $request->session());
        return back()->with('success', $verification->testInbox() ? 'Code available in the local test inbox.' : 'Verification code sent.');
    }

    public function confirmCode(Request $request, PhoneVerification $verification)
    {
        $data = $request->validate(['code' => 'required|digits:4']);
        $verification->confirm($request->user(), (string) $data['code']);
        $request->session()->forget('otp_test_code');
        return redirect('/account')->with('success', 'Phone verified.');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/');
    }

    public function socialRedirect(string $provider)
    {
        abort_unless($this->providers()[$provider] ?? false, 404);
        return Socialite::driver($provider)->redirect();
    }

    public function socialCallback(Request $request, string $provider)
    {
        abort_unless($this->providers()[$provider] ?? false, 404);
        try {
            $identity = Socialite::driver($provider)->user();
        } catch (\Laravel\Socialite\Two\InvalidStateException) {
            return redirect('/login')->with('error', 'The sign-in session expired. Try again.');
        }
        $email = Str::lower((string) $identity->getEmail());
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return redirect('/login')->with('error', 'The provider did not return an email address.');
        }
        $match = DB::table('social_identities')->where(['provider' => $provider, 'subject' => $identity->getId()])->first();
        if (! $match && User::where('email', $email)->exists()) {
            return redirect('/login')->with('error', 'Sign in with the existing account’s password.');
        }
        $user = $match ? User::findOrFail($match->user_id) : DB::transaction(function () use ($provider, $identity, $email) {
            $account = User::create(['name' => Str::limit($identity->getName() ?: 'Retecho member', 100, ''),
                'username' => 'member_'.Str::lower(Str::random(16)), 'email' => $email, 'password' => Str::random(64)]);
            $account->profile()->create();
            DB::table('social_identities')->insert(['user_id' => $account->id, 'provider' => $provider,
                'subject' => $identity->getId(), 'created_at' => now(), 'updated_at' => now()]);
            return $account;
        });
        abort_if($user->suspended_at, 403);
        if (! $match) event(new Registered($user));
        Auth::login($user);
        $request->session()->regenerate();
        return redirect()->intended('/account');
    }

    private function providers(): array
    {
        return collect(['google', 'facebook'])->mapWithKeys(fn ($provider) => [$provider =>
            (bool) (config("services.$provider.client_id") && config("services.$provider.client_secret") && config("services.$provider.redirect"))])->all();
    }
}
