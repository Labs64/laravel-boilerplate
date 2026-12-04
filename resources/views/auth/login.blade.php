@extends('auth.layouts.auth')

@section('title', __('views.auth.login.header'))
@section('subtitle', __('views.auth.login.subtitle'))

@push('head')
    @vite('resources/js/passkeys.js')
    @if(config('app.show_sample_users'))
        @vite('resources/js/sample-users.js')
    @endif
@endpush

@section('content')
    <form method="POST" action="{{ route('login.store') }}" data-busy="{{ __('views.password.busy') }}">
        @csrf
        <div class="form-group">
            <label class="form-label" for="email">{{ __('views.auth.login.input_0') }}</label>
            <input class="form-control" id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="email" required autofocus>
        </div>
        <div class="form-group">
            <label class="form-label" for="password">{{ __('views.auth.login.input_1') }}</label>
            <input class="form-control" id="password" type="password" name="password" autocomplete="current-password" required>
        </div>
        <div class="auth-actions">
            <label class="form-check">
                <input type="checkbox" name="remember" @checked(old('remember'))> {{ __('views.auth.login.input_2') }}
            </label>
            <a href="{{ route('password.request') }}">{{ __('views.auth.login.action_1') }}</a>
        </div>
        <button type="submit" class="btn btn-primary btn-block">{{ __('views.auth.login.action_0') }}</button>
    </form>

    {{-- Shown by resources/js/passkeys.js when the browser supports passkeys. --}}
    <div class="auth-passkey" hidden>
        <div class="auth-divider">{{ __('views.auth.login.or') }}</div>
        <button type="button" class="btn btn-outline btn-block" data-passkey-login data-error="{{ __('views.auth.login.passkey_error') }}"><x-icon name="key" /> {{ __('views.auth.login.passkey') }}</button>
        <div class="form-error" role="alert" data-passkey-error hidden></div>
    </div>

    @php($socialProviders = \App\Http\Controllers\Auth\SocialLoginController::configuredProviders())

    @if($socialProviders)
        <div class="auth-divider">{{ __('views.auth.login.message_0') }}</div>
        <div class="social-buttons">
            @foreach($socialProviders as $provider)
                <a class="btn btn-outline" href="{{ route('social.redirect', [$provider]) }}">{{ __("views.auth.social.{$provider}") }}</a>
            @endforeach
        </div>
    @endif

    @if(config('auth.users.registration'))
        <div class="auth-footer">
            {{ __('views.auth.login.message_1') }} <a href="{{ route('register') }}">{{ __('views.auth.login.action_2') }}</a>
        </div>
    @endif

    @if(config('app.show_sample_users'))
        <div class="sample-users">
            <p class="sample-users-title"><span class="chip">{{ __('views.welcome.sample_badge') }}</span> {{ __('views.welcome.sample_users') }}</p>
            @foreach(config('app.sample_users') as $sample)
                <button type="button" class="sample-user" data-sample-email="{{ $sample['email'] }}" data-sample-password="{{ $sample['password'] }}" data-copied="{{ __('views.welcome.sample_copied') }}">
                    <span>{{ __($sample['label']) }}</span>
                    <span class="sample-user-credentials"><code>{{ $sample['email'] }}</code> / <code>{{ $sample['password'] }}</code></span>
                </button>
            @endforeach
            <p class="sample-users-hint">{{ __('views.welcome.sample_hint') }}</p>
        </div>
    @endif
@endsection
