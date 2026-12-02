@extends('layouts.welcome')

{{-- What a search result or a shared link shows, unless META_DESCRIPTION and META_OG_IMAGE say otherwise. --}}
@php
    if (! config('meta.defaults.description')) {
        app('meta')->tag('description', __('views.welcome.tagline'));
        app('meta')->property('og:description', __('views.welcome.tagline'));
    }
    if (! config('meta.defaults.og.image')) {
        app('meta')->property('og:image', asset('images/dashboard.png'));
    }
@endphp

{{-- This page introduces the starter to developers who try it. Replace it with your own product's front page. --}}
@section('content')
    <div class="landing">
        <div class="landing-intro">
            <h1>{{ config('app.name') }}</h1>
            <p class="landing-tagline">{{ __('views.welcome.tagline') }}</p>
            <div class="actions">
                <a class="btn btn-primary btn-lg" href="{{ route('login') }}">{{ __('views.welcome.login') }}</a>
                @if(config('app.repository'))
                    <a class="btn btn-outline btn-lg" href="{{ config('app.repository') }}" rel="noopener">{{ __('views.welcome.source') }}</a>
                @elseif(config('auth.users.registration'))
                    <a class="btn btn-outline btn-lg" href="{{ route('register') }}">{{ __('views.welcome.register') }}</a>
                @endif
            </div>
            <p class="landing-stack">{{ __('views.welcome.stack') }}</p>
        </div>

        <ul class="landing-features">
            @foreach(['areas', 'security', 'admin'] as $feature)
                <li>
                    <h2>{{ __("views.welcome.feature.{$feature}.title") }}</h2>
                    <p>{{ __("views.welcome.feature.{$feature}.text") }}</p>
                </li>
            @endforeach
        </ul>

        <figure class="landing-shot">
            <img src="{{ asset('images/dashboard.png') }}" alt="{{ __('views.welcome.screenshot_alt') }}" width="1440" height="900" loading="lazy">
        </figure>

        @if(config('app.show_sample_users'))
            <section class="landing-try" aria-labelledby="try-title">
                <h2 id="try-title">{{ __('views.welcome.try.title') }}</h2>
                <p class="muted">{{ __('views.welcome.try.text') }}</p>
                <div class="landing-samples">
                    @foreach(config('app.sample_users') as $sample)
                        <a class="landing-sample" href="{{ route('login', ['sample' => $sample['email']]) }}">
                            <strong>{{ __($sample['label']) }}</strong>
                            <span>{{ $sample['email'] }} · {{ $sample['password'] }}</span>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif
    </div>
@endsection
