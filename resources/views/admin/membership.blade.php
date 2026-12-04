@extends('admin.layouts.admin')

@section('title', __('views.membership.title'))

@php
    $mode = config('protection.driver') === 'fake' ? 'fake' : (config('protection.product_number') === 'LB-DEMO' ? 'demo' : 'own');
    $module = config('protection.membership.product_module_number');
    $pricing = config('protection.pricing.product_module_number');
    $console = 'https://ui.netlicensing.io/#';
@endphp

@section('page-header')
    <div class="page-header">
        <div class="page-header-row">
            <h1 class="page-title">{{ __('views.membership.title') }}</h1>
        </div>
        <p class="page-subtitle">{{ __('views.membership.admin.intro') }}</p>
    </div>
@endsection

@section('content')
    <div class="row col-8-4">
        <div class="stack">
            {{-- Who has a valid plan. --}}
            <div class="row col-2" id="membership-summary">
                <x-stat :label="__('views.membership.admin.summary.valid')" icon="star" tone="green">
                    {{ $summary['valid'] }}
                    <small>{{ __('views.membership.admin.summary.valid_note') }}</small>
                </x-stat>
                <x-stat :label="__('views.membership.admin.summary.invalid')" icon="user-off" :tone="$summary['invalid'] ? 'yellow' : 'teal'">
                    {{ $summary['invalid'] }}
                    <small>{{ __('views.membership.admin.summary.invalid_note') }}</small>
                </x-stat>
                <x-stat :label="__('views.membership.admin.summary.unchecked')" icon="refresh" tone="blue">
                    {{ $summary['unchecked'] }}
                    <small>{{ __('views.membership.admin.summary.unchecked_note') }}</small>
                </x-stat>
                <x-stat :label="__('views.membership.admin.summary.exempt')" icon="shield" tone="purple">
                    {{ $summary['exempt'] }}
                    <small>{{ __('views.membership.admin.summary.exempt_note', ['roles' => implode(', ', (array) config('protection.except_roles'))]) }}</small>
                </x-stat>
            </div>
        </div>

        {{-- Where the answers come from. --}}
        <section class="card connection-card connection-{{ $mode }}" id="licensing-connection">
            <div class="card-header">
                <h2 class="card-title">{{ __('views.membership.connection.title') }}</h2>
                <span class="chip connection-chip">{{ __("views.membership.admin.mode.{$mode}") }}</span>
            </div>
            <div class="card-body">
                <p class="connection-lead">{{ __("views.membership.connection.{$mode}") }}</p>
                <dl class="connection-facts">
                    @if($mode === 'fake')
                        <div>
                            <dt>{{ __('views.membership.admin.fake_state') }}</dt>
                            <dd><code>{{ config('protection.fake.default') }}</code></dd>
                        </div>
                    @else
                        <div>
                            <dt>{{ __('views.membership.admin.api_key') }}</dt>
                            <dd>
                                @if(config('protection.connection.api_key'))
                                    <x-status :on="true" :yes="__('views.membership.admin.api_key_set')" />
                                @else
                                    <x-status :on="false" :no="__('views.membership.admin.api_key_missing')" />
                                @endif
                            </dd>
                        </div>
                    @endif
                    <div><dt>{{ __('views.membership.admin.product') }}</dt><dd>@if(config('protection.product_number'))<code>{{ config('protection.product_number') }}</code>@else<span class="muted">{{ __('views.membership.admin.not_set') }}</span>@endif</dd></div>
                    <div><dt>{{ __('views.membership.admin.subscription_module') }}</dt><dd>@if($module)<code>{{ $module }}</code>@else<span class="muted">{{ __('views.membership.admin.not_set') }}</span>@endif</dd></div>
                    <div><dt>{{ __('views.membership.admin.pricing_module') }}</dt><dd>@if($pricing)<code>{{ $pricing }}</code>@else<span class="muted">{{ __('views.membership.admin.not_used') }}</span>@endif</dd></div>
                </dl>
                @if($mode !== 'own')
                    <h3 class="connection-next">{{ __('views.membership.connection.next') }}</h3>
                    <ol class="steps-list">
                        <li>{{ __('views.membership.connection.step_1') }} <a href="https://l64.cc/nlaff/VXZPYHCTC" target="_blank" rel="noopener">netlicensing.io<span class="visually-hidden"> {{ __('views.common.opens_new_tab') }}</span></a>.</li>
                        <li>{{ __('views.membership.connection.step_2') }}</li>
                        <li>{{ __('views.membership.connection.step_3') }}</li>
                        <li>
                            {{ __('views.membership.connection.step_4') }}
                            <pre class="connection-env" tabindex="0"><code>NETLICENSING_DRIVER=netlicensing
NETLICENSING_APIKEY=…
NETLICENSING_PRODUCT_NUMBER=…
NETLICENSING_PRODUCT_MODULE_NUMBER=…</code></pre>
                        </li>
                        <li>
                            {{ __('views.membership.connection.step_5') }}
                            <pre class="connection-env" tabindex="0"><code>php artisan app:doctor --licensing</code></pre>
                        </li>
                    </ol>
                @endif
                <div class="connection-links">
                    <a class="btn btn-outline btn-sm" href="{{ config('protection.guide_url') }}" target="_blank" rel="noopener">{{ __('views.membership.admin.guide') }}<span class="visually-hidden"> {{ __('views.common.opens_new_tab') }}</span></a>
                    @if($mode === 'own')
                        <a class="btn btn-ghost btn-sm" href="{{ $console }}" target="_blank" rel="noopener">{{ __('views.membership.admin.console') }}<span class="visually-hidden"> {{ __('views.common.opens_new_tab') }}</span></a>
                    @endif
                </div>
            </div>
        </section>
    </div>

    {{-- Every user with their plan. --}}
    <section class="card mt-4" id="membership-users">
        <div class="card-header">
            <h2 class="card-title">{{ __('views.membership.admin.users_title') }}</h2>
        </div>
        <div class="table-responsive" tabindex="0">
            <table class="table">
                <thead>
                <tr>
                    <th>@sortablelink('name', __('views.admin.users.index.user'), ['page' => $users->currentPage()])</th>
                    <th>{{ __('views.membership.admin.plan') }}</th>
                    <th>{{ __('views.membership.admin.last_checked') }}</th>
                    <th><span class="visually-hidden">{{ __('views.membership.table_header_6') }}</span></th>
                </tr>
                </thead>
                <tbody>
                @foreach($users as $user)
                    @php
                        $exempt = $user->hasRoles(config('protection.except_roles'));
                        $validation = $user->protectionValidation;
                        $result = $validation?->getValidationResult($module);
                    @endphp
                    <tr>
                        <td>
                            <span class="cell-person">
                                <a href="{{ route('admin.users.show', $user) }}">{{ $user->name }}</a>
                                <small class="muted">{{ $user->email }}</small>
                            </span>
                        </td>
                        <td>
                            @if($exempt)
                                <x-status :on="true" :yes="__('views.membership.not_required')" no="" />
                            @elseif(! $validation)
                                <x-status :on="false" yes="" :no="__('views.membership.admin.never_checked')" off="muted" />
                            @else
                                <span class="plan-cell">
                                    <x-status :on="$validation->isValid($module)" :yes="__('views.membership.valid')" :no="__('views.membership.not_valid')" off="yellow" />
                                    @if($pricing && $validation->planName($pricing))
                                        <span class="chip">{{ $validation->planName($pricing) }}</span>
                                    @endif
                                    @if(! empty($result['expires']))
                                        <small class="muted">{{ __('views.membership.admin.until', ['date' => rescue(fn () => \Illuminate\Support\Carbon::parse($result['expires'])->isoFormat('LL'), $result['expires'], false)]) }}</small>
                                    @endif
                                    <small class="muted module-number">{{ $module }}</small>
                                </span>
                            @endif
                        </td>
                        <td class="cell-date">
                            @if($validation)
                                <time datetime="{{ $validation->updated_at?->toIso8601String() }}" title="{{ $validation->updated_at?->isoFormat('LLL') }}">{{ $validation->updated_at?->diffForHumans() }}</time>
                            @else
                                <span class="muted">–</span>
                            @endif
                        </td>
                        <td>
                            @unless($exempt)
                                <div class="row-actions">
                                    <form method="POST" action="{{ route('admin.membership.repeat', $user) }}">
                                        @csrf
                                        <button class="btn btn-outline btn-sm" type="submit" aria-label="{{ __('views.membership.admin.check_again') }}: {{ $user->email }}">
                                            <x-icon name="refresh" /> {{ __('views.membership.admin.check_again') }}
                                        </button>
                                    </form>
                                </div>
                            @endunless
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        {{ $users->appends(request()->except('page'))->links() }}
    </section>

    {{-- Where plans and members are managed. --}}
    <section class="card mt-4 how-to" id="membership-manage">
        <div class="card-header"><h2 class="card-title">{{ __('views.membership.how_to') }}</h2></div>
        <div class="card-body">
            <div class="manage-links">
                <a class="manage-link" href="{{ $console }}/products/{{ config('protection.product_number') }}/modules/{{ $module }}/edit" target="_blank" rel="noopener">
                    <strong>{{ __('views.membership.admin.manage_plans') }}</strong>
                    <small class="muted">{{ __('views.membership.admin.manage_plans_note') }}</small>
                    <span class="visually-hidden"> {{ __('views.common.opens_new_tab') }}</span>
                </a>
                <a class="manage-link" href="{{ $console }}/customers?productNumber={{ config('protection.product_number') }}" target="_blank" rel="noopener">
                    <strong>{{ __('views.membership.admin.manage_members') }}</strong>
                    <small class="muted">{{ __('views.membership.admin.manage_members_note') }}</small>
                    <span class="visually-hidden"> {{ __('views.common.opens_new_tab') }}</span>
                </a>
                <a class="manage-link" href="{{ route('admin.permissions') }}">
                    <strong>{{ __('views.membership.admin.manage_access') }}</strong>
                    <small class="muted">{{ __('views.membership.admin.manage_access_note') }}</small>
                </a>
            </div>
            <p class="muted text-small mt-3">{{ __('views.membership.powered_by') }} <a href="https://l64.cc/nlaff/VXZPYHCTC" target="_blank" rel="noopener">Labs64 NetLicensing</a></p>
        </div>
    </section>
@endsection
