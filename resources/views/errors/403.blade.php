@extends('layouts.app')

@section('title', 'No access')

@section('content')
    <div class="text-center py-5">
        <h1 class="display-4 fw-bold">403</h1>
        <p class="lead">This belongs to another user, so you cannot open or change it.</p>
        <a href="{{ route('home') }}" class="btn btn-primary">Go to my dashboard</a>
    </div>
@endsection
