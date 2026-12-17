<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">

    <x-gdpr::consent-mode />
    <title>@yield('title', 'Admin') - {{ config('app.name') }} admin</title>

    @vite(['resources/css/app.scss', 'resources/js/app.js'])
</head>
<body class="admin">
    <header class="admin__header">
        <a class="admin__brand" href="{{ route('adminportal.index') }}">Fotobook admin</a>
        <nav class="admin__nav" aria-label="Admin sections">
            <a href="{{ route('adminportal.index') }}" @if(request()->routeIs('adminportal.index', 'adminportal.user')) aria-current="page" @endif>Users</a>
            <a href="{{ route('adminportal.transactions') }}" @if(request()->routeIs('adminportal.transactions')) aria-current="page" @endif>Transactions</a>
            <a href="{{ route('gdpr.admin.dashboard') }}" @if(request()->routeIs('gdpr.admin.*')) aria-current="page" @endif>{{ __('GDPR') }}</a>
        </nav>
        <form action="{{ route('adminportal.logout') }}" method="POST">
            @csrf
            <button type="submit" class="btn btn-secondary btn-sm">Log out</button>
        </form>
    </header>

    <main class="admin__main">
        <h1 class="page-title">@yield('title')</h1>
        @yield('content')
    </main>
    <x-gdpr::banner />
</body>
</html>
