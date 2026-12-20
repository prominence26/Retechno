@extends('layouts.app')

@section('title', 'Users')

@section('content')
    @include('admin.menu')
    <h1 class="h3 mb-3">Users</h1>

    <div class="card">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th><span class="visually-hidden">Actions</span></th></tr></thead>
                <tbody>
                    @foreach ($users as $user)
                        <tr>
                            <td>{{ $user->name }}</td>
                            <td>{{ $user->email }}</td>
                            <td>{{ ucfirst($user->role) }}</td>
                            <td>{{ $user->suspended_at ? 'Suspended' : 'Active' }}</td>
                            <td class="text-end">
                                @if ($user->role != 'admin')
                                    <form action="{{ route('admin.users.update', $user) }}" method="POST">
                                        @csrf
                                        @method('PUT')
                                        <button type="submit" class="btn btn-sm btn-outline-{{ $user->suspended_at ? 'success' : 'danger' }}">{{ $user->suspended_at ? 'Restore' : 'Suspend' }}</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-4">{{ $users->links() }}</div>
@endsection
