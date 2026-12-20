@extends('layouts.app')

@section('title', 'Add reference profile')

@section('content')
    @include('admin.menu')
    <h1 class="h3 mb-3">Add reference profile</h1>

    <form action="{{ route('admin.reference-profiles.store') }}" method="POST" class="card card-body">
        @csrf
        @include('admin.reference-profiles.form-fields', ['profile' => null])
        <div>
            <button type="submit" class="btn btn-primary">Save</button>
            <a href="{{ route('admin.reference-profiles.index') }}" class="btn btn-link">Cancel</a>
        </div>
    </form>
@endsection
