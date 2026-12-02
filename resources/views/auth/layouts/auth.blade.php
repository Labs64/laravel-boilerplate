@extends('layouts.app')

@push('head')
    @vite('resources/js/forms.js')
@endpush

@section('page')
    <main class="auth-page">
        <div class="auth-card">
            <div class="auth-brand">
                <a href="{{ url('/') }}">
                    <div class="brand-icon" aria-hidden="true">{{ mb_substr(config('app.name'), 0, 1) }}</div>
                    <div class="brand-name">{{ config('app.name') }}</div>
                </a>
            </div>

            <h1 class="auth-title">@yield('title')</h1>

            @if (session('status'))
                <div class="alert alert-success mt-4" role="status">{{ session('status') }}</div>
            @endif

            @if ($errors->any())
                {{-- Not escaped: auth.notconfirmed contains a link. Messages come from the language files. --}}
                <div class="alert alert-error mt-4" role="alert"><div class="alert-body">{!! $errors->first() !!}</div></div>
            @endif

            <div class="mt-5">
                @yield('content')
            </div>

            <p class="auth-legal">&copy; {{ date('Y') }} {{ config('app.name') }}. {{ __('views.auth.login.copyright') }} @include('partials.legal-links')</p>
            @include('partials.locale-switcher')
        </div>
    </main>
@endsection
