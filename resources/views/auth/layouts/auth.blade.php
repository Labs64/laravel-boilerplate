@extends('layouts.app')

@push('head')
    @vite('resources/js/forms.js')
@endpush

@section('page')
    <main class="auth-page auth-split">
        {{-- What the application offers: shown beside the form on wide screens. Change the texts under views.auth.aside in lang. --}}
        <aside class="auth-aside" aria-label="{{ config('app.name') }}">
            <a class="auth-aside-brand" href="{{ url('/') }}">
                <span class="brand-icon" aria-hidden="true">{{ mb_substr(config('app.name'), 0, 1) }}</span>
                <span>{{ config('app.name') }}</span>
            </a>
            <div class="auth-aside-body">
                <p class="auth-aside-title">{{ __('views.auth.aside.title', ['app' => config('app.name')]) }}</p>
                <ul class="auth-aside-points">
                    @foreach(array_filter(['areas' => 'star', 'roles' => 'shield', 'plans' => config('protection.enabled') ? 'key' : null]) as $point => $icon)
                        <li>
                            <span class="auth-aside-icon" aria-hidden="true"><x-icon :name="$icon" /></span>
                            <span><strong>{{ __("views.auth.aside.{$point}") }}</strong><small>{{ __("views.auth.aside.{$point}_text") }}</small></span>
                        </li>
                    @endforeach
                </ul>
            </div>
            <p class="auth-aside-note"><x-icon name="lock" /> {{ __('views.auth.aside.secure') }}</p>
        </aside>

        <div class="auth-main">
            <div class="auth-card">
                <div class="auth-brand">
                    <a href="{{ url('/') }}">
                        <div class="brand-icon" aria-hidden="true">{{ mb_substr(config('app.name'), 0, 1) }}</div>
                        <div class="brand-name">{{ config('app.name') }}</div>
                    </a>
                </div>

                <h1 class="auth-title">@yield('title')</h1>
                @hasSection('subtitle')
                    <p class="auth-subtitle">@yield('subtitle')</p>
                @endif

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
            </div>
            @include('partials.footer', ['class' => 'auth-footer-line'])
        </div>
    </main>
@endsection
