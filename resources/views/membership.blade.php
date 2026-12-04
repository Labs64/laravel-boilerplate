@extends('layouts.shell')

@section('title', ($denied ?? false) && ($deniedFeature ?? null) ? __('views.membership.page.denied_title', ['feature' => $deniedFeature]) : __('views.membership.title'))

@section('content')
    @if($denied)
        <div class="alert alert-warning membership-denied" role="status">
            <x-icon name="alert" class="alert-icon" />
            <span class="alert-body">{{ $deniedFeature ? __('views.membership.page.denied_feature', ['feature' => $deniedFeature]) : __('views.membership.page.denied') }}</span>
        </div>
    @endif

    <div class="row {{ ($plans || $plansNote) ? 'col-2' : 'single' }}">
        <section class="card" id="membership-plan">
            <div class="card-header"><h2 class="card-title">{{ __('views.membership.page.your_plan') }}</h2></div>
            <div class="card-body">
                @include('partials.membership-status', ['status' => $status, 'shopUrl' => $shopUrl, 'shop' => true, 'missingFeature' => $deniedFeatureKey ?? null])

                @if($status['required'])
                    <form class="mt-3" method="POST" action="{{ route('protection.membership.check') }}">
                        @csrf
                        <button class="btn btn-outline" type="submit">{{ __('views.membership.page.check') }}</button>
                    </form>
                    <p class="muted mt-3 text-small">{{ __('views.membership.page.how') }}</p>
                @endif
            </div>
        </section>

        @if($plans || $plansNote)
            <section class="card" id="membership-plans">
                <div class="card-header"><h2 class="card-title">{{ __('views.membership.plans.header') }}</h2></div>
                <div class="card-body">
                    <ul class="item-list">
                        @foreach($plans as $plan)
                            <li>
                                <span class="item-main">
                                    <strong>{{ $plan['name'] }}</strong>
                                    @isset($plan['description'])
                                        <br><small class="muted">{{ $plan['description'] }}</small>
                                    @endisset
                                </span>
                                @if(isset($plan['price']))
                                    <span class="num">{{ number_format((float) $plan['price'], 2) }} {{ $plan['currency'] ?? '' }}</span>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                    @if($plansNote)
                        <p class="muted">{{ $plansNote }}</p>
                    @endif
                </div>
            </section>
        @endif
    </div>
@endsection
