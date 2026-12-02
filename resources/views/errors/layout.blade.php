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
        <main class="error-page">
            <div class="error-content">
                <div class="error-code">{{ $code }}</div>
                <h1 class="error-title">{{ $title }}</h1>
                <p class="error-message">{{ $message }}</p>
                <div class="error-actions">
                    <a class="btn btn-primary" href="{{ url('/') }}">{{ __('views.errors.home') }}</a>
                </div>
            </div>
        </main>
    </body>
</html>
