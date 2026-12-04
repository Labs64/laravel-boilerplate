@extends('layouts.shell')

@section('title', __('views.account.header'))

@section('content')
    @php
        $hasConnections = $providers->isNotEmpty() || config('api.enabled');
        $hasTwoFactor = $user->hasEnabledTwoFactorAuthentication();
        $passkeyCount = $user->passkeys->count();
        $level = $hasTwoFactor && $passkeyCount ? 'all' : ($hasTwoFactor ? 'two_factor' : ($passkeyCount ? 'passkey' : 'password'));
        $passwordFormOpen = $errors->has('current_password') || ($errors->any() && old('form') === 'password');
        $deleteFormOpen = $errors->any() && old('form') === 'delete';
    @endphp

    {{-- Who you are, and how well the account is protected. --}}
    <section class="card account-summary" id="account-summary" aria-label="{{ __('views.account.summary.label') }}">
        <span class="account-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
        <div class="account-summary-main">
            <p class="account-summary-name">{{ $user->name }}</p>
            <p class="muted">{{ $user->email_is_placeholder ? __('views.account.summary.no_email') : $user->email }}</p>
            <p class="chips chips-inline mt-2">
                @foreach($user->roles as $role)
                    <span class="chip">{{ $role->name }}</span>
                @endforeach
                <span class="muted text-small">{{ __('views.account.summary.since', ['date' => $user->created_at?->isoFormat('LL')]) }}</span>
            </p>
        </div>
        <a class="account-level account-level-{{ $level }}" href="#group-security">
            <x-icon name="shield" />
            <span>
                <strong>{{ __("views.account.summary.level.{$level}") }}</strong>
                <small>{{ __("views.account.summary.hint.{$level}") }}</small>
            </span>
        </a>
    </section>

    <div class="account-layout">
        <nav class="account-nav" aria-label="{{ __('views.account.sections') }}">
            <a href="#group-profile">{{ __('views.account.group.profile') }}</a>
            @if(config('protection.enabled'))
                <a href="#group-plan">{{ __('views.account.group.plan') }}</a>
            @endif
            <a href="#group-security">{{ __('views.account.group.security') }}</a>
            @if($hasConnections)
                <a href="#group-connections">{{ __('views.account.group.connections') }}</a>
            @endif
            <a href="#group-danger">{{ __('views.account.group.danger') }}</a>
        </nav>

        <div class="account">
        <section class="account-group" id="group-profile" aria-labelledby="group-profile-title">
            <h2 class="account-group-title" id="group-profile-title">{{ __('views.account.group.profile') }}</h2>
        <div class="card public-panel" id="account-profile">
            <form method="POST" action="{{ route('account.update') }}">
                @csrf
                @method('PUT')
                <div class="form-group">
                    <label class="form-label" for="name">{{ __('views.account.profile.name') }}</label>
                    <input class="form-control" id="name" type="text" name="name" value="{{ old('name', $user->name) }}" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="email">{{ __('views.account.profile.email') }}</label>
                    <input class="form-control" id="email" type="email" name="email" value="{{ old('email', $user->email) }}"
                           @disabled(! config('auth.users.change_email')) required>
                </div>
                <button class="btn btn-primary" type="submit">{{ __('views.account.profile.save') }}</button>
            </form>
        </div>
        </section>

        @if(config('protection.enabled'))
        <section class="account-group" id="group-plan" aria-labelledby="group-plan-title">
            <h2 class="account-group-title" id="group-plan-title">{{ __('views.account.group.plan') }}</h2>
        <div class="card public-panel" id="account-membership">
            <div class="setting-head"><h3>{{ __('views.membership.title') }}</h3></div>
            @include('partials.membership-status', ['status' => $membership, 'shopUrl' => $shopUrl, 'shop' => ! session('impersonator_id')])
            <p class="mt-2"><a href="{{ route('protection.membership') }}">{{ __('views.account.membership.plans') }}</a></p>
        </div>
        </section>
        @endif

        <section class="account-group" id="group-security" aria-labelledby="group-security-title">
            <h2 class="account-group-title" id="group-security-title">{{ __('views.account.group.security') }}</h2>
        <div class="card public-panel" id="account-password">
            <div class="setting-head">
                <h3>{{ __('views.account.password.header') }}</h3>
            </div>
            <p class="muted">{{ __('views.account.password.intro') }}</p>
            <details class="account-fold" id="password-fold" {{ $passwordFormOpen ? 'open' : '' }}>
                <summary class="btn btn-outline">{{ __('views.account.password.header_action') }}</summary>
            <form method="POST" action="{{ route('account.password') }}">
                @csrf
                @method('PUT')
                <input type="hidden" name="form" value="password">
                <div class="form-group">
                    <label class="form-label" for="current_password">{{ __('views.account.password.current') }}</label>
                    <input class="form-control" id="current_password" type="password" name="current_password" autocomplete="current-password" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="password">{{ __('views.account.password.new') }}</label>
                    <input class="form-control" id="password" type="password" name="password" autocomplete="new-password" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="password_confirmation">{{ __('views.account.password.confirm') }}</label>
                    <input class="form-control" id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" required>
                </div>
                <button class="btn btn-primary" type="submit">{{ __('views.account.password.save') }}</button>
            </form>
            </details>
        </div>

        @unless($user->email_is_placeholder)
            @include('account.two-factor')
            @include('account.passkeys')
        @endunless

        @if($sessions->isNotEmpty())
            <div class="card public-panel">
                <div class="setting-head"><h3>{{ __('views.account.sessions.header') }}</h3></div>
                @foreach($sessions as $session)
                    <div class="account-provider">
                        <span>
                            {{ __('views.account.sessions.device', ['address' => $session->ip_address, 'time' => \Illuminate\Support\Carbon::createFromTimestamp($session->last_activity)->diffForHumans()]) }}
                        </span>
                        @if($session->id !== request()->session()->getId())
                            <form method="POST" action="{{ route('account.sessions.destroy', [$session->id]) }}">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-ghost" type="submit">{{ __('views.account.sessions.sign_out') }}</button>
                            </form>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
        </section>

        @if($hasConnections)
        <section class="account-group" id="group-connections" aria-labelledby="group-connections-title">
            <h2 class="account-group-title" id="group-connections-title">{{ __('views.account.group.connections') }}</h2>
        @if($providers->isNotEmpty())
        <div class="card public-panel" id="account-social">
            <div class="setting-head"><h3>{{ __('views.account.social.header') }}</h3></div>
            @forelse($providers as $provider)
                <div class="account-provider">
                    <span>{{ __("views.auth.social.{$provider}") }}</span>
                    @if($user->providers->firstWhere('provider', $provider))
                        <form method="POST" action="{{ route('account.social.unlink', [$provider]) }}">
                            @csrf
                            @method('DELETE')
                            <button class="btn btn-ghost" type="submit">{{ __('views.account.social.unlink') }}</button>
                        </form>
                    @elseif(in_array($provider, $configured, true))
                        <a class="btn btn-outline" href="{{ route('account.social.link', [$provider]) }}">{{ __('views.account.social.link') }}</a>
                    @endif
                </div>
            @empty
                <p>{{ __('views.account.social.none') }}</p>
            @endforelse
        </div>
        @endif
        @if(config('api.enabled'))
            @include('account.api-tokens')
        @endif
        </section>
        @endif

        <section class="account-group account-danger" id="group-danger" aria-labelledby="group-danger-title">
            <h2 class="account-group-title" id="group-danger-title">{{ __('views.account.group.danger') }}</h2>
        <div class="card public-panel" id="account-delete">
            <p class="muted">{{ __('views.account.delete.warning') }}</p>
            @if($confirmProviders && ! $identityConfirmed)
                <p>{{ __('views.account.delete.confirm_identity') }}</p>
                @foreach($confirmProviders as $provider)
                    <form method="POST" action="{{ route('account.confirm', [$provider]) }}">
                        @csrf
                        <button class="btn btn-outline" type="submit">{{ __('views.account.delete.confirm_with', ['provider' => __("views.auth.social.{$provider}")]) }}</button>
                    </form>
                @endforeach
            @else
                <details class="account-fold" id="delete-fold" {{ $deleteFormOpen ? 'open' : '' }}>
                <summary class="btn btn-outline text-red">{{ __('views.account.delete.action') }}…</summary>
                <form method="POST" action="{{ route('account.destroy') }}"
                      data-confirm="{{ __('views.account.delete.confirm') }}"
                      data-confirm-title="{{ __('views.confirm.title') }}"
                      data-confirm-action="{{ __('views.account.delete.action') }}"
                      data-confirm-cancel="{{ __('views.admin.users.edit.cancel') }}">
                    @csrf
                    @method('DELETE')
                    <input type="hidden" name="form" value="delete">
                    @unless($identityConfirmed)
                        <div class="form-group">
                            <label class="form-label" for="delete_password">{{ __('views.account.delete.password') }}</label>
                            <input class="form-control" id="delete_password" type="password" name="password" autocomplete="current-password" required>
                        </div>
                    @endunless
                    <button class="btn btn-danger" type="submit">{{ __('views.account.delete.action') }}</button>
                </form>
                </details>
            @endif
        </div>
        </section>

        </div>
    </div>

    <x-tour name="account" :steps="[
        ['element' => '#account-profile', 'title' => __('views.tour.account.profile.title'), 'description' => __('views.tour.account.profile.description')],
        ['element' => '#account-membership', 'title' => __('views.tour.account.plan.title'), 'description' => __('views.tour.account.plan.description')],
        ['element' => '#account-password', 'title' => __('views.tour.account.password.title'), 'description' => __('views.tour.account.password.description')],
        ['element' => '#account-two-factor', 'title' => __('views.tour.account.two_factor.title'), 'description' => __('views.tour.account.two_factor.description')],
        ['element' => '#account-passkeys', 'title' => __('views.tour.account.passkeys.title'), 'description' => __('views.tour.account.passkeys.description')],
        ['element' => '#account-delete', 'title' => __('views.tour.account.delete.title'), 'description' => __('views.tour.account.delete.description')],
    ]" :beacons="$user->hasEnabledTwoFactorAuthentication() ? [] : [['element' => '#account-two-factor', 'title' => __('views.tour.tip.two_factor.title'), 'description' => __('views.tour.tip.two_factor.description')]]" />
@endsection

@push('head')
    @vite('resources/js/account.js')
@endpush
