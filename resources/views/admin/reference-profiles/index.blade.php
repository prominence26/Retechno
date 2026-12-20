@extends('layouts.app')

@section('title', 'Reference profiles')

@section('content')
    @include('admin.menu')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
        <h1 class="h3 mb-0">Reference profiles</h1>
        <a href="{{ route('admin.reference-profiles.create') }}" class="btn btn-primary">Add profile</a>
    </div>
    <p class="text-muted">The Validation Engine compares every listing with these values.</p>

    <div class="card">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr><th>Device model</th><th>RAM (GB)</th><th>Storage (GB)</th><th>Architecture</th><th>Mass (kg)</th><th>CO₂e (kg)</th><th><span class="visually-hidden">Actions</span></th></tr></thead>
                <tbody>
                    @forelse ($profiles as $profile)
                        <tr>
                            <td>{{ $profile->deviceModel->brand }} {{ $profile->deviceModel->name }}<div class="small text-muted">{{ $profile->deviceModel->category->name }}</div></td>
                            <td>{{ implode(', ', $profile->ram_options) }}</td>
                            <td>{{ implode(', ', $profile->storage_options) }}</td>
                            <td>{{ $profile->architecture }}</td>
                            <td>{{ $profile->mass_kg }}</td>
                            <td>{{ $profile->carbon_kg }}</td>
                            <td class="text-nowrap text-end">
                                <a href="{{ route('admin.reference-profiles.edit', $profile) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                                <form action="{{ route('admin.reference-profiles.destroy', $profile) }}" method="POST" class="d-inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete this profile?')">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-4">No profiles yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-4">{{ $profiles->links() }}</div>
@endsection
