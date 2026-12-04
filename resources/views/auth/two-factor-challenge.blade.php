@extends('auth.layouts.auth')

@section('title', __('views.auth.two_factor.header'))
@section('subtitle', __('views.auth.two_factor.subtitle'))

@section('content')
    <form method="POST" action="{{ route('two-factor.login.store') }}">
        @csrf
        <p>{{ __('views.auth.two_factor.intro') }}</p>
        <div class="form-group">
            <label class="form-label" for="code">{{ __('views.auth.two_factor.code') }}</label>
            <input class="form-control" id="code" type="text" name="code" inputmode="numeric" autocomplete="one-time-code" autofocus>
        </div>
        <details class="form-group">
            <summary>{{ __('views.auth.two_factor.use_recovery_code') }}</summary>
            <label class="form-label" for="recovery_code">{{ __('views.auth.two_factor.recovery_code') }}</label>
            <input class="form-control" id="recovery_code" type="text" name="recovery_code" autocomplete="off">
        </details>
        <button type="submit" class="btn btn-primary btn-block">{{ __('views.auth.two_factor.action') }}</button>
    </form>

    <div class="auth-footer">
        <a href="{{ route('login') }}">{{ __('views.auth.two_factor.back') }}</a>
    </div>
@endsection
