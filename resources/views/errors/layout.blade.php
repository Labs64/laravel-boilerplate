{{--
    Shared error page. Kept free of sessions, the database and view composers,
    because it has to render when those are what failed.
--}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ in_array(strtok(app()->getLocale(), '_-'), config('app.rtl_locales'), true) ? 'rtl' : 'ltr' }}" data-theme="light" data-sw="off">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex">
        <title>{{ $title }} | {{ config('app.name') }}</title>
        <script>
            (function () {
                var theme;
                try { theme = localStorage.getItem('theme'); } catch (e) {}
                theme = theme || (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
                document.documentElement.setAttribute('data-theme', theme);
            })();
        </script>
        @if(file_exists(public_path('hot')) || file_exists(public_path('build/manifest.json')))
            @vite('resources/css/app.scss')
        @endif
    </head>
    <body>
        <div class="error-shell">
            <header>
            <a class="error-brand" href="{{ url('/') }}">
                <span class="error-brand-mark" aria-hidden="true">{{ mb_strtoupper(mb_substr(config('app.name'), 0, 1)) }}</span>
                {{ config('app.name') }}
            </a>
            </header>
            <main class="error-page">
                <div class="error-content">
                    <p class="error-code" aria-hidden="true">{{ $code }}</p>
                    <h1 class="error-title">{{ $title }}</h1>
                    <p class="error-message">{{ $message }}</p>
                    <div class="error-actions">
                        {{-- Reloading helps only where the cause passes: an expired form, a rate limit, a failure or maintenance. --}}
                        @if(in_array($code, [419, 429, 500, 503], true))
                            <a class="btn btn-primary" href="{{ url()->current() }}">{{ __('views.errors.retry') }}</a>
                            <a class="btn btn-outline" href="{{ url('/') }}">{{ __('views.errors.home') }}</a>
                        @else
                            <a class="btn btn-primary" href="{{ url('/') }}">{{ __('views.errors.home') }}</a>
                        @endif
                    </div>
                </div>
            </main>
            <footer class="error-footer">@include('partials.supporters')</footer>
        </div>
    </body>
</html>
