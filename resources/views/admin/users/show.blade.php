@extends('admin.layouts.admin')

@section('title', __('views.admin.users.show.title', ['name' => $user->name]))

@section('content')
    @include('admin.users.invite-link')

    <div class="card">
        <div class="table-responsive">
            <table class="table details-table">
                <tbody>
                <tr>
                    <th scope="row">{{ __('views.admin.users.show.table_header_0') }}</th>
                    <td><img class="avatar-img" src="{{ $user->avatar }}" alt="" width="64" height="64"></td>
                </tr>
                <tr>
                    <th scope="row">{{ __('views.admin.users.show.table_header_1') }}</th>
                    <td class="wrap">{{ $user->name }}</td>
                </tr>
                <tr>
                    <th scope="row">{{ __('views.admin.users.show.table_header_2') }}</th>
                    <td><a href="mailto:{{ $user->email }}">{{ $user->email }}</a></td>
                </tr>
                <tr>
                    <th scope="row">{{ __('views.admin.users.show.table_header_3') }}</th>
                    <td>{{ $user->roles->pluck('name')->implode(', ') }}</td>
                </tr>
                <tr>
                    <th scope="row">{{ __('views.admin.users.show.table_header_4') }}</th>
                    <td><x-status :on="$user->active" :yes="__('views.admin.users.show.active')" :no="__('views.admin.users.show.inactive')" /></td>
                </tr>
                <tr>
                    <th scope="row">{{ __('views.admin.users.show.table_header_5') }}</th>
                    <td><x-status :on="$user->confirmed" :yes="__('views.admin.users.show.confirmed')" :no="__('views.admin.users.show.not_confirmed')" off="yellow" /></td>
                </tr>
                @foreach(['table_header_6' => $user->created_at, 'table_header_7' => $user->updated_at, 'table_header_8' => $user->last_login] as $label => $date)
                    <tr>
                        <th scope="row">{{ __("views.admin.users.show.{$label}") }}</th>
                        <td class="wrap">{{ $date ? "{$date} ({$date->diffForHumans()})" : __('views.admin.users.show.never') }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>

    @if($canChange)
        <form class="mt-4" method="POST" action="{{ route('admin.users.invite', $user) }}">
            @csrf
            <button class="btn btn-outline" type="submit">{{ __('views.admin.users.invite.resend') }}</button>
        </form>
    @endif

    <section class="card mt-4" id="access">
        <div class="card-header">
            <h2 class="card-title">{{ __('views.admin.access.title') }}</h2>
        </div>
        <div class="card-body">
            <p class="muted">{{ __('views.admin.access.intro') }}</p>
        </div>
        <div class="table-responsive">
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
