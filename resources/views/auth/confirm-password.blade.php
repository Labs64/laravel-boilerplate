@extends('auth.layouts.auth')

@section('title', __('views.auth.confirm_password.header'))
@section('subtitle', __('views.auth.confirm_password.subtitle'))

@section('content')
    <form method="POST" action="{{ route('password.confirm.store') }}">
        @csrf
        <p>{{ __('views.auth.confirm_password.intro') }}</p>
        <div class="form-group">
            <label class="form-label" for="password">{{ __('views.auth.login.input_1') }}</label>
            <input class="form-control" id="password" type="password" name="password" autocomplete="current-password" required autofocus>
        </div>
        <button type="submit" class="btn btn-primary btn-block">{{ __('views.auth.confirm_password.action') }}</button>
    </form>

    <div class="auth-footer">
        <a href="{{ route('account') }}">{{ __('views.auth.confirm_password.back') }}</a>
    </div>
@endsection
