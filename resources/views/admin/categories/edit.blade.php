@extends('layouts.app')

@section('title', 'Edit category')

@section('content')
    @include('admin.menu')
    <h1 class="h3 mb-3">Edit category</h1>

    <form action="{{ route('admin.categories.update', $category) }}" method="POST" class="card card-body">
        @csrf
        @method('PUT')
        <div class="mb-3">
            <label for="name" class="form-label">Name</label>
            <input type="text" id="name" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $category->name) }}">
            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div>
            <button type="submit" class="btn btn-primary">Save</button>
            <a href="{{ route('admin.categories.index') }}" class="btn btn-link">Cancel</a>
        </div>
    </form>
@endsection
