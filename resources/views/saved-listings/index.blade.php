@extends('layouts.app')

@section('title', 'Saved listings')

@section('content')
    <h1 class="h3 mb-3">Saved listings</h1>
    @include('components.listing-grid', ['emptyText' => 'You have not saved any listing yet.'])
@endsection
