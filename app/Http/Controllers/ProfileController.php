<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    public function edit()
    {
        return view('profiles.edit', ['user' => Auth::user()]);
    }

    public function update(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'username' => ['required', 'alpha_dash:ascii', 'min:3', 'max:40', Rule::unique('users')->ignore($user)],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user)],
        ]);

        // Whoever controls the email can reset the password, so changing it needs the password.
        if ($validated['email'] != $user->email) {
            $request->validate(['email_password' => 'required|current_password']);
        }

        $user->update($validated);

        return back()->with('pesan', 'Account updated.');
    }

    public function password(Request $request)
    {
        $validated = $request->validate([
            'current_password' => 'required|current_password',
            'password' => 'required|string|min:8|confirmed',
        ]);

        Auth::user()->update(['password' => $validated['password']]);

        return back()->with('pesan', 'Password changed.');
    }
}
