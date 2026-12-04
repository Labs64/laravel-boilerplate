<div class="card public-panel" id="account-passkeys">
    <div class="setting-head">
        <h3>{{ __('views.account.passkeys.header') }}</h3>
        <span class="chip {{ $user->passkeys->isNotEmpty() ? 'chip-on' : 'chip-off' }}">{{ trans_choice('views.account.passkeys.count', $user->passkeys->count(), ['count' => $user->passkeys->count()]) }}</span>
    </div>
    <p class="muted">{{ __('views.account.passkeys.intro') }}</p>

    @foreach($user->passkeys as $passkey)
        <div class="account-provider">
            <span>
                {{ $passkey->name }}
                <small class="text-muted">
                    {{ $passkey->last_used_at ? __('views.account.passkeys.last_used', ['time' => $passkey->last_used_at->diffForHumans()]) : __('views.account.passkeys.never_used') }}
                </small>
            </span>
            <form method="POST" action="{{ route('passkey.destroy', $passkey) }}" data-confirm="{{ __('views.account.passkeys.remove_confirm', ['name' => $passkey->name]) }}" data-confirm-title="{{ __('views.account.passkeys.remove') }}" data-confirm-action="{{ __('views.account.passkeys.remove') }}">
                @csrf
                @method('DELETE')
                <button class="btn btn-outline btn-sm" type="submit">{{ __('views.account.passkeys.remove') }}</button>
            </form>
        </div>
    @endforeach

    {{-- Shown by resources/js/passkeys.js when the browser supports passkeys. --}}
    <form data-passkey-register hidden data-error="{{ __('views.account.passkeys.error') }}" data-confirm-url="{{ route('account.confirm-password') }}" data-status-url="{{ route('password.confirmation') }}">
        <div class="form-group">
            <label class="form-label" for="passkey_name">{{ __('views.account.passkeys.name') }}</label>
            <input class="form-control" id="passkey_name" type="text" name="name" maxlength="100" placeholder="{{ __('views.account.passkeys.name_example') }}" required>
        </div>
        <button class="btn btn-primary" type="submit">{{ __('views.account.passkeys.add') }}</button>
        <div class="form-error" role="alert" data-passkey-error hidden></div>
    </form>
</div>
