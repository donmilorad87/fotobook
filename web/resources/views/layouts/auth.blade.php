<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <x-gdpr::consent-mode />
    <title>@yield('title', 'Login') - {{ config('app.name') }}</title>

    @vite(['resources/css/app.scss', 'resources/js/app.js'])
</head>
<body>
    <div class="auth-layout">
        <div class="auth-card">
            <div class="auth-logo">
                <h1>Fotobook</h1>
                <p>Photo Selection Made Simple</p>
            </div>

            @if (session('error'))
                <div class="alert alert-danger" role="alert">
                    {{ session('error') }}
                </div>
            @endif

            @if (session('status'))
                <div class="alert alert-success" role="status">
                    {{ session('status') }}
                </div>
            @endif

            @yield('content')
        </div>
        @include('partials.legal-links')
    </div>
    <x-gdpr::banner />
</body>
</html>
