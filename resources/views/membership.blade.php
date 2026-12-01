@extends('layouts.welcome')

@section('content')
    <h1>{{ __('views.membership.page.title') }}</h1>

    <div class="card public-panel">
        @if($valid)
            <p>{{ __('views.membership.page.confirmed') }}</p>
            @if($expires)
                <p>{{ __('views.membership.page.expires', ['date' => \Illuminate\Support\Carbon::parse($expires)->toDayDateTimeString()]) }}</p>
            @endif
        @else
            <p>{{ __('views.membership.page.not_confirmed') }}</p>
        @endif

        @if($shopUrl)
            <p><a class="btn btn-primary" href="{{ $shopUrl }}">{{ __('views.membership.page.renew') }}</a></p>
        @elseif($shopRequested)
            <p>{{ __('views.membership.page.shop_unavailable') }}</p>
        @endif
    </div>
@endsection
