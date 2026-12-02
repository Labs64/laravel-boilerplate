@extends('layouts.welcome')

@section('content')
    <div class="landing">
        <h1>{{ config('app.name') }}</h1>
        <p>{{ __('views.welcome.tagline') }}</p>
        <div class="actions">
            <a class="btn btn-primary btn-lg" href="{{ route('login') }}">{{ __('views.welcome.login') }}</a>
            @if(config('auth.users.registration'))
                <a class="btn btn-outline btn-lg" href="{{ route('register') }}">{{ __('views.welcome.register') }}</a>
            @endif
        </div>
    </div>
@endsection
