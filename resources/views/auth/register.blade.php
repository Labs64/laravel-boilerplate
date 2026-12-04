@extends('auth.layouts.auth')

@section('title', __('views.auth.register.header'))
@section('subtitle', __('views.auth.register.subtitle'))

@section('content')
    <form method="POST" action="{{ route('register.store') }}" id="register-form" data-busy="{{ __('views.password.busy') }}">
        @csrf
        @foreach([
            ['name', 'text', 'input_0', 'name'],
            ['email', 'email', 'input_1', 'email'],
            ['password', 'password', 'input_2', 'new-password'],
            ['password_confirmation', 'password', 'input_3', 'new-password'],
        ] as [$field, $type, $label, $autocomplete])
            <x-field :name="$field" :type="$type" :label="__('views.auth.register.'.$label)" :autocomplete="$autocomplete" required
                     :autofocus="$loop->first" :help="$field === 'password' ? __('views.password.rule') : null" />
        @endforeach

        @if(config('legal.pages') && config('legal.accept_at_registration'))
            <div class="form-group">
                <label class="form-check">
                    <input type="checkbox" name="terms" value="1" class="@error('terms') is-invalid @enderror" required @checked(old('terms'))>
                    {{ __('views.auth.register.accept_terms') }}
                    <a href="{{ route('legal.terms') }}" target="_blank" rel="noopener">{{ __('views.legal.terms') }}</a>,
                    <a href="{{ route('legal.privacy') }}" target="_blank" rel="noopener">{{ __('views.legal.privacy') }}</a>
                </label>
            </div>
        @endif

        @if(config('auth.captcha.registration'))
            <x-recaptcha form="register-form" class="btn btn-primary btn-block">{{ __('views.auth.register.action_1') }}</x-recaptcha>
        @else
            <button type="submit" class="btn btn-primary btn-block">{{ __('views.auth.register.action_1') }}</button>
        @endif
    </form>

    <div class="auth-footer">
        {{ __('views.auth.register.message') }} <a href="{{ route('login') }}">{{ __('views.auth.register.action_2') }}</a>
    </div>
@endsection
