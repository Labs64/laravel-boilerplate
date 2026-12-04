@extends('auth.layouts.auth')

@section('title', __('views.auth.passwords.reset.header'))
@section('subtitle', __('views.auth.passwords.reset.subtitle'))

@section('content')
    <form method="POST" action="{{ route('password.update') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <div class="form-group">
            <label class="form-label" for="email">{{ __('views.auth.passwords.reset.input_0') }}</label>
            <input class="form-control" id="email" type="email" name="email" value="{{ old('email', $email ?? request('email')) }}" autocomplete="email" required autofocus>
        </div>
        <div class="form-group">
            <label class="form-label" for="password">{{ __('views.auth.passwords.reset.input_1') }}</label>
            <input class="form-control" id="password" type="password" name="password" autocomplete="new-password" required>
        </div>
        <div class="form-group">
            <label class="form-label" for="password_confirmation">{{ __('views.auth.passwords.reset.input_2') }}</label>
            <input class="form-control" id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" required>
        </div>
        <button type="submit" class="btn btn-primary btn-block">{{ __('views.auth.passwords.reset.action') }}</button>
    </form>

    <div class="auth-footer">
        <a href="{{ route('login') }}">{{ __('views.auth.passwords.reset.message') }}</a>
    </div>
@endsection
