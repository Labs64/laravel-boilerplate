{{--
    The user's plan as NetLicensing validates it ($status from App\Support\Membership::status()).
    With 'shop' => true, a button to buy or extend the plan in the NetLicensing Shop ($shopUrl),
    or a note when no link could be made. With a Pricing Table module, the plan's features and quotas;
    with $missingFeature (the access-denied page), that feature is listed and the button offers an upgrade.
--}}
<div class="membership-state">
    @if(! $status['required'])
        <div><x-status :on="true" :yes="__('views.membership.state.not_required')" no="" /></div>
        <p class="muted">{{ __('views.membership.state.not_required_note') }}</p>
    @elseif($status['valid'] === null)
        <div><x-status :on="false" yes="" :no="__('views.membership.state.unknown')" off="yellow" /></div>
        <p class="muted">{{ __('views.membership.state.unknown_note') }}</p>
    @elseif($status['valid'])
        <div><x-status :on="true" :yes="__('views.membership.state.active')" no="" /></div>
        @if($status['expires'])
            <p>{{ __('views.membership.state.until', ['date' => \Illuminate\Support\Carbon::parse($status['expires'])->isoFormat('LL')]) }}</p>
        @endif
        @if($status['daysLeft'] !== null && $status['daysLeft'] >= 0 && $status['daysLeft'] <= 14)
            <div class="alert alert-warning" role="status">{{ trans_choice('views.membership.page.expires_soon', $status['daysLeft'], ['days' => $status['daysLeft']]) }}</div>
        @endif
    @else
        <div><x-status :on="false" yes="" :no="__('views.membership.state.inactive')" /></div>
        <p class="muted">{{ __('views.membership.state.inactive_note') }}</p>
    @endif

    @php
        $missingFeature ??= null;
        $features = $status['pricing']['features'] ?? [];
        if ($missingFeature !== null && ! empty($status['pricing']) && ($features[$missingFeature] ?? false) !== true) {
            $features = [$missingFeature => false] + $features;
        }
        $upgrade = $missingFeature !== null && $status['valid'];
    @endphp
    @if(! empty($status['pricing']))
        <section class="membership-features" aria-labelledby="membership-features-title">
            <h3 class="membership-features-title" id="membership-features-title">
                {{ __('views.membership.features') }}
                @if($status['pricing']['plan'])<span class="chip chip-strong">{{ $status['pricing']['plan'] }}</span>@endif
            </h3>
            @if($features)
                <ul class="item-list">
                    @foreach($features as $feature => $value)
                        <li @class(['membership-feature-missing' => $feature === $missingFeature])>
                            <span class="item-main">{{ \App\Support\Access::featureLabel($feature) }}</span>
                            @if(is_bool($value))
                                <x-status :on="$value" :yes="__('views.membership.included')" :no="__('views.membership.not_included')" off="muted" />
                            @else
                                <span class="membership-quota">{{ $value < 0 ? __('views.membership.unlimited') : __('views.membership.up_to', ['count' => $value]) }}</span>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="muted">{{ __('views.membership.no_features') }}</p>
            @endif
        </section>
    @endif

    @if($status['required'] && ($shop ?? false))
        <div class="actions">
            @if($shopUrl)
                <a class="btn btn-primary" href="{{ $shopUrl }}">{{ $upgrade ? __('views.membership.shop.upgrade', ['feature' => \App\Support\Access::featureLabel($missingFeature)]) : __($status['valid'] ? 'views.membership.shop.extend' : 'views.membership.shop.buy') }}</a>
            @elseif(session('impersonator_id'))
                <p class="muted">{{ __('views.membership.shop.impersonating') }}</p>
            @else
                <p class="muted">{{ __('views.membership.page.shop_unavailable') }}</p>
            @endif
            @if($missingFeature !== null)
                <a class="btn btn-outline" href="{{ route('home') }}">{{ __('views.membership.page.back_home') }}</a>
            @endif
        </div>
        @if($upgrade && $shopUrl)
            <p class="muted text-small">{{ __('views.membership.shop.upgrade_keeps') }}</p>
        @endif
    @endif
</div>
