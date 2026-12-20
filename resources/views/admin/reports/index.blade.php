@extends('layouts.app')

@section('title', 'Reports')

@section('content')
    @include('admin.menu')
    <h1 class="h3">Reports</h1>
    <p class="text-muted">To hide or remove a reported listing, use the Listings tab.</p>

    <div class="card">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr><th>Listing</th><th>Reported by</th><th>Reason</th><th>Details</th><th>Status</th></tr></thead>
                <tbody>
                    @forelse ($reports as $report)
                        <tr>
                            <td>
                                @if ($report->listing->trashed())
                                    {{ $report->listing->title }} (deleted)
                                @else
                                    <a href="{{ route('listings.show', $report->listing) }}">{{ $report->listing->title }}</a>
                                @endif
                            </td>
                            <td>{{ $report->reporter->name }}</td>
                            <td>{{ $reasons[$report->reason] }}</td>
                            <td>{{ $report->details }}</td>
                            <td>
                                <form action="{{ route('admin.reports.update', $report) }}" method="POST" class="d-flex gap-2">
                                    @csrf
                                    @method('PUT')
                                    <select name="status" class="form-select form-select-sm w-auto" aria-label="Report status">
                                        @foreach (['open', 'reviewed', 'dismissed'] as $status)
                                            <option value="{{ $status }}" @selected($report->status == $status)>{{ ucfirst($status) }}</option>
                                        @endforeach
                                    </select>
                                    <button type="submit" class="btn btn-sm btn-outline-primary">Save</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-4">No reports.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-4">{{ $reports->links() }}</div>
@endsection
