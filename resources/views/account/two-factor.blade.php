<div class="card public-panel" id="account-two-factor">
    <div class="setting-head">
        <h3>{{ __('views.account.two_factor.header') }}</h3>
        @if($user->hasEnabledTwoFactorAuthentication())
            <span class="chip chip-on">{{ __('views.account.two_factor.on') }}</span>
        @else
            <span class="chip chip-off">{{ __('views.account.two_factor.off') }}</span>
        @endif
    </div>

    @if($user->hasEnabledTwoFactorAuthentication())
        <p>{{ __('views.account.two_factor.recovery_intro') }}</p>
        <ul class="recovery-codes">
            @foreach($user->recoveryCodes() as $code)
                <li><code>{{ $code }}</code></li>
            @endforeach
        </ul>
        <div class="row-actions row-actions-start">
            <form method="POST" action="{{ route('two-factor.regenerate-recovery-codes') }}">
                @csrf
                <button class="btn btn-outline" type="submit">{{ __('views.account.two_factor.regenerate') }}</button>
            </form>
            <form method="POST" action="{{ route('two-factor.disable') }}" data-confirm="{{ __('views.account.two_factor.disable_confirm') }}" data-confirm-title="{{ __('views.account.two_factor.disable') }}" data-confirm-action="{{ __('views.account.two_factor.disable') }}">
                @csrf
                @method('DELETE')
                <button class="btn btn-danger" type="submit">{{ __('views.account.two_factor.disable') }}</button>
            </form>
        </div>
    @elseif($user->two_factor_secret)
        <p>{{ __('views.account.two_factor.scan') }}</p>
        <img class="two-factor-qr" src="data:image/svg+xml;base64,{{ base64_encode($user->twoFactorQrCodeSvg()) }}" alt="{{ __('views.account.two_factor.qr_alt') }}" width="192" height="192">
        <p>{{ __('views.account.two_factor.secret') }} <code>{{ decrypt($user->two_factor_secret) }}</code></p>
        <form method="POST" action="{{ route('two-factor.confirm') }}">
            @csrf
            <div class="form-group">
                <label class="form-label" for="two_factor_code">{{ __('views.account.two_factor.code') }}</label>
                <input class="form-control" id="two_factor_code" type="text" name="code" inputmode="numeric" autocomplete="one-time-code" required>
                @error('code', 'confirmTwoFactorAuthentication')
                    <div class="form-error" role="alert">{{ $message }}</div>
                @enderror
            </div>
            <button class="btn btn-primary" type="submit">{{ __('views.account.two_factor.confirm') }}</button>
        </form>
        <form class="mt-2" method="POST" action="{{ route('two-factor.disable') }}">
            @csrf
            @method('DELETE')
            <button class="btn btn-ghost" type="submit">{{ __('views.account.two_factor.cancel') }}</button>
        </form>
    @else
        <p>{{ __('views.account.two_factor.intro') }}</p>
        <form method="POST" action="{{ route('two-factor.enable') }}">
            @csrf
            <button class="btn btn-primary" type="submit">{{ __('views.account.two_factor.enable') }}</button>
        </form>
    @endif
</div>
