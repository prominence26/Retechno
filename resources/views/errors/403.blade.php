@extends('layouts.app')

@section('title', 'No access')

@section('content')
    <div class="text-center py-5">
        <h1 class="display-4 fw-bold">403</h1>
        <p class="lead">You cannot open or change this. It belongs to another user, or the device was already sold.</p>
        <a href="{{ route('home') }}" class="btn btn-primary">Go to my dashboard</a>
    </div>
@endsection
