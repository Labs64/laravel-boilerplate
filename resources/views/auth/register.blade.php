@extends('auth.layouts.auth')

@section('title', __('views.auth.register.header'))

@section('content')
    <form method="POST" action="{{ route('register') }}" id="register-form">
        @csrf
        @foreach([
            ['name', 'text', 'input_0', 'name'],
            ['email', 'email', 'input_1', 'email'],
            ['password', 'password', 'input_2', 'new-password'],
            ['password_confirmation', 'password', 'input_3', 'new-password'],
        ] as [$field, $type, $label, $autocomplete])
            <div class="form-group">
                <label class="form-label" for="{{ $field }}">{{ __("views.auth.register.{$label}") }}</label>
                <input class="form-control @error($field) is-invalid @enderror" id="{{ $field }}" type="{{ $type }}" name="{{ $field }}"
                       value="{{ $type === 'password' ? '' : old($field) }}" autocomplete="{{ $autocomplete }}" required @if($loop->first) autofocus @endif>
            </div>
        @endforeach

        @if(config('auth.captcha.registration'))
            <x-recaptcha form="register-form" class="btn btn-primary btn-block">{{ __('views.auth.register.action_1') }}</x-recaptcha>
        @else
            <button type="submit" class="btn btn-primary btn-block">{{ __('views.auth.register.action_1') }}</button>
        @endif
    </form>

    <div class="auth-footer">
        {{ __('views.auth.register.message') }} <a href="{{ route('login') }}">{{ __('views.auth.register.action_2') }}</a>
    </div>
    <p class="auth-legal">{{ __('views.auth.register.copyright_1') }}</p>
@endsection
