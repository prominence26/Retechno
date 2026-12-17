<?php
namespace App\Http\Controllers;

use App\Models\SupportRequest;
use App\Models\User;
use App\Services\ImpactService;
use App\Services\PaymentService;
use App\Services\SafeImage;
use App\Services\WalletService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;

class AccountController
{
    public function index(Request $request, ImpactService $impact)
    {
        $user = $request->user();
        return Inertia::render('Account', ['section' => 'profile', 'profile' => [
            'name' => $user->name, 'email' => $user->email, 'username' => $user->username,
            'bio' => $user->profile?->bio, 'avatar' => $user->profile?->avatar ? '/account/avatar' : null,
            'leaderboard' => $user->profile?->leaderboard ?? false, 'notifications' => $user->profile?->notifications ?? true,
            'phone_verified' => (bool) $user->phone_verified_at,
        ], ...$impact->dashboard($user->id),
            'methods' => DB::table('payment_methods')->where('user_id', $user->id)->get(['id', 'kind', 'label']),
            'tickets' => SupportRequest::where('user_id', $user->id)->latest()->limit(10)->get(['id', 'subject', 'status', 'reply']),
            'notifications' => $user->notifications()->limit(10)->get()->map(fn ($entry) => [
                'id' => $entry->id, 'title' => $entry->data['title'], 'path' => $entry->data['path'], 'unread' => ! $entry->read_at,
            ])]);
    }

    public function profile(Request $request)
    {
        $user = $request->user();
        $request->merge(['username' => Str::lower($request->string('username')->trim()->toString()),
            'email' => Str::lower($request->string('email')->trim()->toString())]);
        $data = $request->validate(['name' => 'required|string|max:100', 'username' => ['required','alpha_dash:ascii','min:3','max:40',Rule::unique('users')->ignore($user)],
            'email' => ['required','email','max:254',Rule::unique('users')->ignore($user)],
            'current_password' => $user->email === $request->input('email') ? 'nullable' : 'required|current_password',
            'bio' => 'nullable|string|max:1000', 'leaderboard' => 'required|boolean', 'notifications' => 'required|boolean',
            'avatar' => 'nullable|image|mimes:jpeg,png,webp|max:3072|dimensions:max_width=4000,max_height=4000']);
        $changed = $data['email'] !== $user->email;
        $path = $request->hasFile('avatar') ? app(SafeImage::class)->store($request->file('avatar'), 'avatars') : null;
        try {
            $old = DB::transaction(function () use ($user, $data, $changed, $path) {
                $locked = User::lockForUpdate()->findOrFail($user->id);
                $locked->fill(collect($data)->only('name', 'email', 'username')->all());
                if ($changed) $locked->email_verified_at = null;
                $locked->save();
                $old = $locked->profile?->avatar;
                $settings = collect($data)->only('bio', 'leaderboard', 'notifications')->all();
                if ($path) $settings['avatar'] = $path;
                $locked->profile()->updateOrCreate(['user_id' => $locked->id], $settings);
                return $old;
            });
        } catch (\Throwable $failure) {
            if ($path) app(SafeImage::class)->delete($path);
            throw $failure;
        }
        if ($path && $old) app(SafeImage::class)->delete($old);
        if ($changed) {
            $user->fresh()->sendEmailVerificationNotification();
            return redirect('/verify-email')->with('success', 'Verify your new email address.');
        }
        return back()->with('success', 'Profile updated.');
    }

    public function avatar(Request $request)
    {
        $path = $request->user()->profile?->avatar;
        abort_unless($path, 404);
        return app(SafeImage::class)->response($path, 60);
    }

    public function password(Request $request)
    {
        $data = $request->validate(['current_password' => 'required|current_password',
            'password' => ['required', 'confirmed', 'max:128', Password::min(10)]]);
        $request->user()->forceFill(['password' => $data['password'], 'remember_token' => Str::random(60)])->save();
        DB::table('sessions')->where('user_id', $request->user()->id)->where('id', '!=', $request->session()->getId())->delete();
        $request->session()->regenerate();
        return back()->with('success', 'Password changed.');
    }

    public function wallet(Request $request)
    {
        $wallet = $request->user()->wallet;
        return Inertia::render('Account', ['section' => 'wallet', 'balance' => $wallet?->simulatedBalance() ?? 0,
            'transactions' => $wallet?->transactions()->latest('id')->paginate(25)]);
    }

    public function topUp(Request $request, PaymentService $payments, WalletService $wallet)
    {
        abort_unless($payments->simulatorEnabled(), 403);
        $data = $request->validate(['amount' => 'required|integer|between:1000,10000000']);
        $wallet->topUp($request->user(), $data['amount']);
        return back()->with('success', 'Simulated top-up posted.');
    }

    public function method(Request $request, PaymentService $payments)
    {
        abort_unless($payments->simulatorEnabled(), 403);
        $data = $request->validate(['kind' => 'required|in:simulator,wallet', 'label' => 'required|string|max:70']);
        DB::table('payment_methods')->upsert([['user_id' => $request->user()->id, ...$data,
            'created_at' => now(), 'updated_at' => now()]], ['user_id', 'kind'], ['label', 'updated_at']);
        return back()->with('success', 'Payment preference saved.');
    }

    public function removeMethod(Request $request, int $method)
    {
        abort_unless(DB::table('payment_methods')->where('user_id', $request->user()->id)->where('id', $method)->delete(), 404);
        return back()->with('success', 'Payment preference removed.');
    }

    public function support(Request $request)
    {
        $data = $request->validate(['subject' => 'required|string|max:120', 'body' => 'required|string|max:3500']);
        SupportRequest::create([...$data, 'user_id' => $request->user()->id]);
        return back()->with('success', 'Support request submitted.');
    }

    public function readNotifications(Request $request)
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);
        return back();
    }

    public function impact(Request $request, ImpactService $impact)
    {
        $dashboard = $impact->dashboard();
        return Inertia::render('Buyer', [
            'section' => 'impact', ...$dashboard, 'breakdown' => $impact->breakdown($dashboard['impactDemo']),
            'impactExample' => $impact->demoExample(), 'leaderboard' => $impact->leaderboard(),
        ]);
    }
}
