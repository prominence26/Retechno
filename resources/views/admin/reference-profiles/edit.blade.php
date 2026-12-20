@extends('layouts.app')

@section('title', 'Edit reference profile')

@section('content')
    @include('admin.menu')
    <h1 class="h3 mb-3">Edit reference profile</h1>

    <form action="{{ route('admin.reference-profiles.update', $profile) }}" method="POST" class="card card-body">
        @csrf
        @method('PUT')
        @include('admin.reference-profiles.form-fields')
        <div>
            <button type="submit" class="btn btn-primary">Save</button>
            <a href="{{ route('admin.reference-profiles.index') }}" class="btn btn-link">Cancel</a>
        </div>
    </form>
@endsection
