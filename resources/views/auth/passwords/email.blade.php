@extends('auth.layouts.auth')

@section('title', __('views.auth.passwords.email.header'))
@section('subtitle', __('views.auth.passwords.email.subtitle'))

@section('content')
    <form method="POST" action="{{ route('password.email') }}">
        @csrf
        <div class="form-group">
            <label class="form-label" for="email">{{ __('views.auth.passwords.email.input') }}</label>
            <input class="form-control" id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="email" required autofocus>
        </div>
        <button type="submit" class="btn btn-primary btn-block">{{ __('views.auth.passwords.email.action') }}</button>
    </form>

    <div class="auth-footer">
        <a href="{{ route('login') }}">{{ __('views.auth.passwords.email.message') }}</a>
    </div>
@endsection
