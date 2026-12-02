{{--
    The user's plan as NetLicensing validates it ($status from App\Support\Membership::status()).
    With 'shop' => true, a button to buy or extend the plan in the NetLicensing Shop ($shopUrl),
    or a note when no link could be made.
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
            <div class="alert alert-warning" role="status">{{ __('views.membership.page.expires_soon', ['days' => $status['daysLeft']]) }}</div>
        @endif
    @else
        <div><x-status :on="false" yes="" :no="__('views.membership.state.inactive')" /></div>
        <p class="muted">{{ __('views.membership.state.inactive_note') }}</p>
    @endif

    @if($status['required'] && ($shop ?? false))
        <div class="actions">
            @if($shopUrl)
                <a class="btn btn-primary" href="{{ $shopUrl }}">{{ __($status['valid'] ? 'views.membership.shop.extend' : 'views.membership.shop.buy') }}</a>
            @elseif(session('impersonator_id'))
                <p class="muted">{{ __('views.membership.shop.impersonating') }}</p>
            @else
                <p class="muted">{{ __('views.membership.page.shop_unavailable') }}</p>
            @endif
        </div>
    @endif
</div>
