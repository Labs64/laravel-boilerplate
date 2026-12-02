@extends('layouts.welcome')

@section('content')
    <div class="landing">
        <div class="landing-intro">
            <h1>{{ config('app.name') }}</h1>
            <p class="landing-tagline">{{ __('views.welcome.tagline') }}</p>
            <div class="actions">
                <a class="btn btn-primary btn-lg" href="{{ route('login') }}">{{ __('views.welcome.login') }}</a>
                @if(config('auth.users.registration'))
                    <a class="btn btn-outline btn-lg" href="{{ route('register') }}">{{ __('views.welcome.register') }}</a>
                @endif
            </div>
        </div>

        <ul class="landing-features">
            @foreach(['areas', 'security', 'plans'] as $feature)
                <li>
                    <h2>{{ __("views.welcome.feature.{$feature}.title") }}</h2>
                    <p>{{ __("views.welcome.feature.{$feature}.text") }}</p>
                </li>
            @endforeach
        </ul>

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
