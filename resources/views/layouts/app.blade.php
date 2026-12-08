<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@hasSection('title')@yield('title') | @endif{{ config('app.name', 'TeamBoard') }}</title>
    <link rel="stylesheet" href="{{ asset('css/teamboard.css') }}">
    @stack('head')
</head>
<body>
    <a class="skip-link" href="#main">Skip to main content</a>

    <header class="site-header">
        <nav class="nav" aria-label="Main">
            <a class="brand" href="{{ url('/') }}">{{ config('app.name', 'TeamBoard') }}</a>
            <ul class="nav-links">
                <li><a href="{{ Route::has('dashboard') ? route('dashboard') : url('/') }}" @class(['active' => request()->routeIs('dashboard')])>Dashboard</a></li>
                <li><a href="{{ route('employees.index') }}" @class(['active' => request()->routeIs('employees.*')])>Directory</a></li>
                <li><a href="{{ route('announcements.index') }}" @class(['active' => request()->routeIs('announcements.*')])>Notices</a></li>
                <li><a href="{{ route('documents.index') }}" @class(['active' => request()->routeIs('documents.*')])>Documents</a></li>
            </ul>
            @auth
                <div class="nav-user">
                    <span>{{ Auth::user()->name }}</span>
                    @if (Route::has('logout'))
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="link-button">Log out</button>
                        </form>
                    @endif
                </div>
            @endauth
        </nav>
    </header>

    <main id="main" class="container" tabindex="-1">
        @if (session('status'))
            <div class="alert alert-success" role="status">{{ session('status') }}</div>
        @endif
        @if (session('error'))
            <div class="alert alert-error" role="alert">{{ session('error') }}</div>
        @endif

        @yield('content')
    </main>

    <footer class="site-footer">
        <p>&copy; {{ date('Y') }} {{ config('app.name', 'TeamBoard') }}</p>
    </footer>

    @stack('scripts')
</body>
</html>
