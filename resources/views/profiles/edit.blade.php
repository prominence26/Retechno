@extends('layouts.app')

@section('title', 'Account settings')

@section('content')
    <h1 class="h3 mb-3">Account settings</h1>

    <div class="row g-4">
        <div class="col-lg-6">
            <form action="{{ route('profiles.update') }}" method="POST" class="card card-body">
                @csrf
                @method('PUT')
                <h2 class="h5">Your details</h2>
                <div class="mb-3">
                    <label for="name" class="form-label">Name</label>
                    <input type="text" id="name" name="name" autocomplete="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $user->name) }}">
                    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="mb-3">
                    <label for="username" class="form-label">Username</label>
                    <input type="text" id="username" name="username" class="form-control @error('username') is-invalid @enderror" value="{{ old('username', $user->username) }}">
                    @error('username')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="mb-3">
                    <label for="email" class="form-label">Email</label>
                    <input type="email" id="email" name="email" autocomplete="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email', $user->email) }}">
                    @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="mb-3">
                    <label for="email_password" class="form-label">Password (only to change your email)</label>
                    <input type="password" id="email_password" name="email_password" autocomplete="current-password" class="form-control @error('email_password') is-invalid @enderror">
                    @error('email_password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <button type="submit" class="btn btn-primary">Save details</button>
            </form>
        </div>

        <div class="col-lg-6">
            <form action="{{ route('profiles.password') }}" method="POST" class="card card-body">
                @csrf
                @method('PUT')
                <h2 class="h5">Change password</h2>
                <div class="mb-3">
                    <label for="current_password" class="form-label">Current password</label>
                    <input type="password" id="current_password" name="current_password" autocomplete="current-password" class="form-control @error('current_password') is-invalid @enderror">
                    @error('current_password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="mb-3">
                    <label for="password" class="form-label">New password</label>
                    <input type="password" id="password" name="password" autocomplete="new-password" class="form-control @error('password') is-invalid @enderror">
                    @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="mb-3">
                    <label for="password_confirmation" class="form-label">Repeat new password</label>
                    <input type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password" class="form-control">
                </div>
                <button type="submit" class="btn btn-primary">Change password</button>
            </form>
        </div>
    </div>
@endsection
