<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Second-hand electronics') | {{ config('app.name') }}</title>
    @vite(['resources/sass/app.scss', 'resources/js/app.js'])
</head>
<body class="d-flex flex-column min-vh-100">
    @include('components.navbar')

    <main class="container py-4 flex-grow-1">
        @if (session('pesan'))
            <div class="alert alert-success" role="alert">{{ session('pesan') }}</div>
        @endif

        @if (session('status'))
            <div class="alert alert-warning" role="alert">{{ session('status') }}</div>
        @endif

        @yield('content')
    </main>

    <footer class="border-top bg-white py-3">
        <div class="container d-flex flex-wrap justify-content-between gap-2 small text-muted">
            <span>{{ config('app.name') }}: good tech deserves a second life.</span>
            <a href="{{ route('impacts.index') }}">Our environmental impact</a>
        </div>
    </footer>
</body>
</html>
