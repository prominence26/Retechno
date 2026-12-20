<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;

class UserController extends Controller
{
    public function index()
    {
        return view('admin.users.index', ['users' => User::latest('id')->paginate(20)]);
    }

    // Suspends an active user, or restores a suspended one.
    public function update(User $user)
    {
        if ($user->role == 'admin') {
            return back()->with('status', 'Admin accounts cannot be suspended.');
        }

        $user->suspended_at = $user->suspended_at ? null : now();
        $user->save();

        return back()->with('pesan', $user->suspended_at ? "{$user->name} was suspended." : "{$user->name} was restored.");
    }
}
