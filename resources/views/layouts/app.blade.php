<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ in_array(strtok(app()->getLocale(), '_-'), config('app.rtl_locales'), true) ? 'rtl' : 'ltr' }}" data-theme="light" data-sw="off"
      data-password-show="{{ __('views.password.show') }}" data-password-hide="{{ __('views.password.hide') }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        {{--CSRF Token--}}
        <meta name="csrf-token" content="{{ csrf_token() }}">

        {{--Title and Meta. A page's "title" section becomes its document title.--}}
        @hasSection('title')
            @php(app('meta')->title(html_entity_decode(trim($__env->yieldContent('title')), ENT_QUOTES)))
        @endif
        @meta

        <link rel="icon" href="{{ asset('favicon.ico') }}">
        <meta name="theme-color" content="#f6f5f1" media="(prefers-color-scheme: light)">
        <meta name="theme-color" content="#0c1513" media="(prefers-color-scheme: dark)">
        {{--The interface font, served by this application (resources/fonts)--}}
        <link rel="preload" href="{{ Vite::asset('resources/fonts/instrument-sans-latin.woff2') }}" as="font" type="font/woff2" crossorigin>

        {{--Apply the stored or system colour theme before the page is painted--}}
        <script>
            (function () {
                var theme;
                try { theme = localStorage.getItem('theme'); } catch (e) {}
                theme = theme || (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
                document.documentElement.setAttribute('data-theme', theme);
            })();
        </script>

        @vite('resources/css/app.scss')
        @stack('head')
    </head>
    <body @yield('body_attributes')>

        @include('partials.impersonation')

        {{--Page--}}
        @yield('page')

        {{--Scripts--}}
        @stack('scripts')

        @include('partials.ga')
    </body>
</html>
