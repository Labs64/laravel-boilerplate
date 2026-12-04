@extends('admin.layouts.admin')

@section('title', __('views.admin.users.show.title', ['name' => $user->name]))

@section('content')
    @include('admin.users.invite-link')

    {{-- Who this is, their state, and what can be done with the account. --}}
    <section class="card account-summary" id="user-summary" aria-label="{{ $user->name }}">
        <span class="account-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
        <div class="account-summary-main">
            <p class="account-summary-name">{{ $user->name }}</p>
            <p><a href="mailto:{{ $user->email }}">{{ $user->email }}</a></p>
            <p class="chips chips-inline mt-2">
                @foreach($user->roles as $role)
                    <span class="chip">{{ $role->name }}</span>
                @endforeach
                <x-status :on="$user->active" :yes="__('views.admin.users.show.active')" :no="__('views.admin.users.show.inactive')" />
                <x-status :on="$user->confirmed" :yes="__('views.admin.users.show.confirmed')" :no="__('views.admin.users.show.not_confirmed')" off="yellow" />
            </p>
        </div>
        <div class="user-summary-actions">
            @if($canChange)
                <a class="btn btn-primary btn-sm" href="{{ route('admin.users.edit', $user) }}"><x-icon name="edit" /> {{ __('views.admin.users.index.edit') }}</a>
                <form method="POST" action="{{ route('admin.users.invite', $user) }}">
                    @csrf
                    <button class="btn btn-outline btn-sm" type="submit">{{ __('views.admin.users.invite.resend') }}</button>
                </form>
            @endif
            @if(auth()->user()->hasRole('administrator') && ! $user->hasRole('administrator'))
                <form method="POST" action="{{ route('admin.users.impersonate', $user) }}">
                    @csrf
                    <button class="btn btn-outline btn-sm" type="submit"><x-icon name="user-check" /> {{ __('views.admin.users.index.impersonate') }}</button>
                </form>
            @endif
        </div>
        <dl class="user-facts">
            @foreach(['joined' => $user->created_at, 'last_login' => $user->last_login, 'updated' => $user->updated_at] as $label => $date)
                <div>
                    <dt>{{ __("views.admin.users.show.{$label}") }}</dt>
                    <dd>
                        @if($date)
                            <time datetime="{{ $date->toIso8601String() }}" title="{{ $date->isoFormat('LLL') }}">{{ $date->diffForHumans() }}</time>
                        @else
                            <span class="muted">{{ __('views.admin.users.show.never') }}</span>
                        @endif
                    </dd>
                </div>
            @endforeach
        </dl>
    </section>

    <section class="card mt-4" id="access">
        <div class="card-header">
            <h2 class="card-title">{{ __('views.admin.access.title') }}</h2>
        </div>
        <div class="card-body">
            <p class="muted">{{ __('views.admin.access.intro') }}</p>
        </div>
        <div class="table-responsive" tabindex="0">
            <table class="table access-table">
                <thead>
                <tr>
                    <th>{{ __('views.admin.access.permission') }}</th>
                    <th>{{ __('views.admin.access.role') }}</th>
                    <th>{{ __('views.admin.access.plan') }}</th>
                    <th>{{ __('views.admin.access.result') }}</th>
                </tr>
                </thead>
                <tbody>
                @foreach($access as $decision)
                    <tr>
                        <td class="wrap"><strong>{{ __(config('permissions.list')[$decision['permission']]) }}</strong><br><code class="muted">{{ $decision['permission'] }}</code></td>
                        <td class="wrap">{{ $decision['roles'] ? implode(', ', $decision['roles']) : '–' }}</td>
                        <td>
                            @if(! (config('permissions.entitlements')[$decision['permission']] ?? null))
                                <span class="muted">{{ __('views.admin.access.no_plan_needed') }}</span>
                            @elseif($decision['reason'] === 'entitled')
                                <x-status :on="true" :yes="__('views.admin.access.plan_valid')" />
                            @elseif(in_array($decision['reason'], ['needs_plan', 'unverified'], true))
                                <x-status :on="false" :no="__('views.admin.access.plan_missing')" off="yellow" />
                            @else
                                <span class="muted">{{ $decision['reason'] === 'administrator' ? __('views.admin.access.plan_exempt') : __('views.admin.access.not_asked') }}</span>
                            @endif
                        </td>
                        <td class="wrap">
                            <x-status :on="$decision['allowed']" :yes="__('views.admin.access.allowed')" :no="__('views.admin.access.refused')" :off="$decision['reason'] === 'no_role' ? 'red' : 'yellow'" />
                            <br><small class="muted">@if($decision['reason'] === 'needs_plan' && $decision['feature']){{ __('views.admin.access.reason.needs_feature', ['feature' => \App\Support\Access::featureLabel($decision['feature'])]) }}@else{{ __('views.admin.access.reason.'.$decision['reason']) }}@endif</small>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </section>
@endsection
