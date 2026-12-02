@extends('layouts.shell')

@section('title', __('views.account.header'))

@section('content')
    <div class="account">
        <div class="card public-panel" id="account-membership">
            <h2>{{ __('views.membership.title') }}</h2>
            @include('partials.membership-status', ['status' => $membership, 'shopUrl' => $shopUrl, 'shop' => ! session('impersonator_id')])
            <p style="margin-top: 10px"><a href="{{ route('protection.membership') }}">{{ __('views.account.membership.plans') }}</a></p>
        </div>

        <div class="card public-panel" id="account-profile">
            <h2>{{ __('views.account.profile.header') }}</h2>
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

        <div class="card public-panel" id="account-password">
            <h2>{{ __('views.account.password.header') }}</h2>
            <form method="POST" action="{{ route('account.password') }}">
                @csrf
                @method('PUT')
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
        </div>

        @unless($user->email_is_placeholder)
            @include('account.two-factor')
            @include('account.passkeys')
        @endunless

        @if(config('api.enabled'))
            @include('account.api-tokens')
        @endif

        <div class="card public-panel">
            <h2>{{ __('views.account.social.header') }}</h2>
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

        @if($sessions->isNotEmpty())
            <div class="card public-panel">
                <h2>{{ __('views.account.sessions.header') }}</h2>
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

        <div class="card public-panel" id="account-delete">
            <h2>{{ __('views.account.delete.header') }}</h2>
            <p>{{ __('views.account.delete.warning') }}</p>
            @if($confirmProviders && ! $identityConfirmed)
                <p>{{ __('views.account.delete.confirm_identity') }}</p>
                @foreach($confirmProviders as $provider)
                    <form method="POST" action="{{ route('account.confirm', [$provider]) }}">
                        @csrf
                        <button class="btn btn-outline" type="submit">{{ __('views.account.delete.confirm_with', ['provider' => __("views.auth.social.{$provider}")]) }}</button>
                    </form>
                @endforeach
            @else
                <form method="POST" action="{{ route('account.destroy') }}"
                      data-confirm="{{ __('views.account.delete.confirm') }}"
                      data-confirm-title="{{ __('views.confirm.title') }}"
                      data-confirm-action="{{ __('views.account.delete.action') }}"
                      data-confirm-cancel="{{ __('views.admin.users.edit.cancel') }}">
                    @csrf
                    @method('DELETE')
                    @unless($identityConfirmed)
                        <div class="form-group">
                            <label class="form-label" for="delete_password">{{ __('views.account.delete.password') }}</label>
                            <input class="form-control" id="delete_password" type="password" name="password" autocomplete="current-password" required>
                        </div>
                    @endunless
                    <button class="btn btn-danger" type="submit">{{ __('views.account.delete.action') }}</button>
                </form>
            @endif
        </div>
    </div>

    <x-tour name="account" :steps="[
        ['element' => '#account-profile', 'title' => __('views.tour.account.profile.title'), 'description' => __('views.tour.account.profile.description')],
        ['element' => '#account-password', 'title' => __('views.tour.account.password.title'), 'description' => __('views.tour.account.password.description')],
        ['element' => '#account-delete', 'title' => __('views.tour.account.delete.title'), 'description' => __('views.tour.account.delete.description')],
    ]" />
@endsection

@push('head')
    @vite('resources/js/account.js')
@endpush
