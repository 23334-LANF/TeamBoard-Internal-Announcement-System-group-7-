{{-- Standalone error layout: does not use the app layout, so it works even when the database or session is down. --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title') | {{ config('app.name', 'TeamBoard') }}</title>
    <link rel="stylesheet" href="{{ asset('css/teamboard.css') }}">
    <style>
        .error-page { max-width: 560px; margin: 4rem auto; text-align: center; background: #fff;
                      border: 1px solid var(--border); border-radius: 6px; padding: 2rem 1.5rem; }
        .error-code { font-size: 3.5rem; font-weight: 700; color: var(--primary); margin: 0; line-height: 1; }
        .error-page h1 { font-size: 1.5rem; margin: .75rem 0 .5rem; }
        .error-page p { color: var(--muted); }
        .error-page .actions a { display: inline-block; margin: .25rem; padding: .45rem 1rem; border-radius: 4px;
                                 background: var(--primary); color: #fff; text-decoration: none; }
        .error-page .actions a.secondary { background: #fff; color: var(--primary); border: 1px solid var(--primary); }
    </style>
</head>
<body>
    <header class="site-header">
        <nav class="nav" aria-label="Main">
            <a class="brand" href="{{ url('/') }}">{{ config('app.name', 'TeamBoard') }}</a>
        </nav>
    </header>
    <main id="main" class="container">
        <div class="error-page">
            <p class="error-code">@yield('code')</p>
            <h1>@yield('title')</h1>
            <p>@yield('message')</p>
            <p class="actions">
                <a href="{{ url('/dashboard') }}">Go to the dashboard</a>
                <a href="javascript:history.back()" class="secondary">Go back</a>
            </p>
        </div>
    </main>
</body>
</html>
