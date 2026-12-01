@extends('layouts.welcome')

@section('content')
    <h1>{{ __('views.membership.page.title') }}</h1>

    <div class="card public-panel">
        @if($valid)
            <p>{{ __('views.membership.page.confirmed') }}</p>
            @if($expires)
                <p>{{ __('views.membership.page.expires', ['date' => \Illuminate\Support\Carbon::parse($expires)->toDayDateTimeString()]) }}</p>
            @endif
            @if($daysLeft !== null && $daysLeft >= 0 && $daysLeft <= 14)
                <div class="alert alert-warning" role="status">{{ __('views.membership.page.expires_soon', ['days' => $daysLeft]) }}</div>
            @endif
        @else
            <p>{{ __('views.membership.page.not_confirmed') }}</p>
        @endif

        @if($shopUrl)
            <p><a class="btn btn-primary" href="{{ $shopUrl }}">{{ __('views.membership.page.renew') }}</a></p>
        @elseif($shopRequested)
            <p>{{ __('views.membership.page.shop_unavailable') }}</p>
        @endif

        @if($canCheck)
            <form method="POST" action="{{ route('protection.membership.check') }}">
                @csrf
                <button class="btn btn-outline" type="submit">{{ __('views.membership.page.check') }}</button>
            </form>
        @endif
    </div>

    @if($plans || $plansNote)
        <div class="card public-panel">
            <h2>{{ __('views.membership.plans.header') }}</h2>
            @foreach($plans as $plan)
                <div class="account-provider">
                    <span>
                        <strong>{{ $plan['name'] }}</strong>
                        @isset($plan['description'])
                            <small class="text-muted">{{ $plan['description'] }}</small>
                        @endisset
                    </span>
                    @if(isset($plan['price']))
                        <span>{{ number_format((float) $plan['price'], 2) }} {{ $plan['currency'] ?? '' }}</span>
                    @endif
                </div>
            @endforeach
            @if($plansNote)
                <p class="text-muted">{{ $plansNote }}</p>
            @endif
        </div>
    @endif
@endsection
