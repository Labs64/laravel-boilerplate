@extends('admin.layouts.admin')

@section('title', __('views.admin.dashboard.title'))

@php
    $levels = collect(\App\Support\LogStats::LEVELS)
        ->mapWithKeys(fn ($level, $i) => [$level => __("views.admin.dashboard.log_level_{$i}")]);
    $sources = ['registration_form' => __('views.admin.dashboard.source_0')]
        + collect(\App\Http\Controllers\Auth\SocialLoginController::PROVIDERS)
            ->mapWithKeys(fn ($provider) => [$provider => __('views.auth.social.'.$provider)])->all();
@endphp

@section('page-header')
    <div class="page-header">
        <div class="page-header-row">
            <div>
                <h1 class="page-title">{{ __('views.admin.dashboard.title') }}</h1>
                <p class="page-subtitle">{{ __('views.admin.dashboard.subtitle', ['name' => auth()->user()->name, 'date' => now()->isoFormat('dddd, LL')]) }}</p>
            </div>
        </div>
        @include('partials.quick-actions')
    </div>
@endsection

@section('content')
    @if($doctorFailures->isNotEmpty())
        <details class="card" id="doctor" open>
            <summary class="card-header">
                <h2 class="card-title">{{ __('views.admin.dashboard.doctor.title') }}</h2>
            </summary>
            <div class="card-body">
                <p class="muted">{{ __('views.admin.dashboard.doctor.intro') }}</p>
                <ul class="item-list mt-3">
                    @foreach($doctorFailures as $row)
                        <li>
                            <span class="item-main">
                                <strong>{{ $row['label'] }}</strong>
                                <br><small class="muted">{{ $row['hint'] }}</small>
                            </span>
                            <span class="item-meta">{{ $row['fatal'] ? __('views.admin.dashboard.doctor.failed') : __('views.admin.dashboard.doctor.warning') }}</span>
                        </li>
                    @endforeach
                </ul>
                <p class="muted text-small mt-3">{{ __('views.admin.dashboard.doctor.command') }}</p>
            </div>
        </details>
    @endif

    @if(! config('protection.enabled') && isAdmin())
        <div class="alert alert-info" id="licensing-off" role="note">
            <span class="alert-body">{{ __('views.admin.dashboard.licensing_off') }} <a href="{{ config('protection.guide_url') }}" target="_blank" rel="noopener">{{ __('views.admin.dashboard.licensing_guide') }}<span class="visually-hidden"> {{ __('views.common.opens_new_tab') }}</span></a></span>
        </div>
    @endif

    <section class="card attention-card" id="attention">
        <div class="card-header"><h2 class="card-title">{{ __('views.admin.dashboard.todo.title') }}</h2></div>
        <div class="card-body">@include('partials.attention-list')</div>
    </section>

    <div class="row {{ $counts['memberships'] !== null ? 'col-3' : 'col-2' }}" id="summary">
            <x-stat :label="__('views.admin.dashboard.users')" icon="users">
                {{ $counts['users'] }}
                <small class="page-subtitle">{{ __('views.admin.dashboard.users_new', ['count' => $counts['users_new']]) }}</small>
                @php($peak = max(1, max(array_column($signups, 'count'))))
                <span class="sparkline" role="img" aria-label="{{ __('views.admin.dashboard.signups_trend', ['count' => array_sum(array_column($signups, 'count'))]) }}">
                    @foreach($signups as $day)
                        <span class="spark-bar{{ $day['count'] ? '' : ' is-zero' }}" style="--h: {{ max(8, round($day['count'] / $peak * 100)) }}%" title="{{ $day['date']->isoFormat('ll') }}: {{ $day['count'] }}"></span>
                    @endforeach
                </span>
            </x-stat>
        @if($counts['memberships'] !== null)
            <x-stat :label="__('views.admin.dashboard.memberships')" icon="star" tone="purple">
                {{ $counts['memberships'] }}
                <small class="page-subtitle">{{ __('views.admin.dashboard.memberships_detail') }}</small>
            </x-stat>
        @endif
        <x-stat :label="__('views.admin.dashboard.two_factor_short')" icon="shield" tone="blue">
            @php($share = $counts['users'] ? round($counts['two_factor'] / $counts['users'] * 100) : 0)
            {{ $share }}%
            <small class="page-subtitle">{{ __('views.admin.dashboard.two_factor_detail', ['count' => $counts['two_factor'], 'total' => $counts['users']]) }}</small>
            <span class="meter" aria-hidden="true"><span style="width: {{ $share }}%"></span></span>
        </x-stat>
    </div>

    @if($recentUsers !== null || $recentActivity !== null)
        <div class="row col-2">
            @if($recentUsers !== null)
                <section class="card" id="recent_users">
                    <div class="card-header">
                        <h2 class="card-title">{{ __('views.admin.dashboard.recent_users') }}</h2>
                        <a class="btn btn-ghost btn-sm" href="{{ route('admin.users') }}">{{ __('views.admin.dashboard.all_users') }}</a>
                    </div>
                    <div class="card-body">
                        <ul class="item-list">
                            @foreach($recentUsers as $recent)
                                <li>
                                    <span class="item-main">
                                        <a href="{{ route('admin.users.show', $recent) }}">{{ $recent->name }}</a>
                                        <br><small class="muted">{{ $recent->email }}</small>
                                    </span>
                                    <span class="item-meta">
                                        @unless($recent->confirmed)
                                            <x-status :on="false" yes="" :no="__('views.admin.dashboard.unconfirmed')" off="yellow" />
                                        @endunless
                                        {{ $recent->created_at?->diffForHumans() }}
                                    </span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </section>
            @endif

            @if($recentActivity !== null)
                <section class="card" id="recent_activity">
                    <div class="card-header">
                        <h2 class="card-title">{{ __('views.admin.dashboard.recent_activity') }}</h2>
                        <a class="btn btn-ghost btn-sm" href="{{ route('admin.activity') }}">{{ __('views.admin.dashboard.all_activity') }}</a>
                    </div>
                    <div class="card-body">
                        <ul class="item-list">
                            @forelse($recentActivity as $activity)
                                <li>
                                    <span class="item-main">
                                        {{ __('views.admin.activity.events.'.$activity->description) }}
                                        @if($activity->properties['subject_label'] ?? null)
                                            <br><small class="muted">{{ $activity->properties['subject_label'] }}</small>
                                        @endif
                                    </span>
                                    <span class="item-meta">{{ $activity->causer?->name ?? __('views.admin.activity.system') }} · {{ $activity->created_at?->diffForHumans() }}</span>
                                </li>
                            @empty
                                <li class="muted">{{ __('views.admin.activity.empty') }}</li>
                            @endforelse
                        </ul>
                    </div>
                </section>
            @endif
        </div>
    @endif

    @can('logs.view')
    <div class="row col-8-4">
        <section class="card" id="log_activity" data-url="{{ route('admin.dashboard.log.chart', [], false) }}" data-levels="{{ $levels->toJson() }}">
            <div class="card-header card-header-wrap">
                <h2 class="card-title">{{ __('views.admin.dashboard.sub_title_0') }}</h2>
                <div class="range-controls">
                    <select class="form-control form-control-inline" data-range-preset aria-label="{{ __('views.admin.dashboard.range') }}" >
                        <option value="week">{{ __('views.admin.dashboard.last_7_days') }}</option>
                        <option value="month">{{ __('views.admin.dashboard.last_30_days') }}</option>
                        <option value="this-month">{{ __('views.admin.dashboard.this_month') }}</option>
                        <option value="last-month">{{ __('views.admin.dashboard.last_month') }}</option>
                        <option value="custom">{{ __('views.admin.dashboard.custom') }}</option>
                    </select>
                    <span class="range-dates" data-range-dates hidden>
                    <label>{{ __('views.admin.dashboard.from') }}
                        <input class="form-control" type="date" data-range-from value="{{ now()->subDays(6)->toDateString() }}" max="{{ now()->toDateString() }}">
                    </label>
                    <label>{{ __('views.admin.dashboard.to') }}
                        <input class="form-control" type="date" data-range-to value="{{ now()->toDateString() }}">
                    </label>
                    </span>
                </div>
            </div>
            <div class="card-body">
                <div class="alert alert-error" data-error role="alert" hidden>{{ __('views.admin.dashboard.load_error') }}</div>
                <p class="chart-note muted" data-note hidden>{{ __('views.admin.dashboard.no_log_entries') }}</p>
                <div class="chart-box" data-chart role="img" aria-label="{{ __('views.admin.dashboard.sub_title_0') }}"></div>
            </div>
        </section>

        <div class="stack">
        <section class="card" id="log_levels">
            <div class="card-header">
                <h2 class="card-title">{{ __('views.admin.dashboard.sub_title_1') }}</h2>
            </div>
            <div class="card-body">
                <ul class="level-list">
                    @foreach($levels as $level => $name)
                        <li data-level="{{ $level }}">
                            <div class="level-head"><span>{{ $name }}</span><span class="num" data-count>0</span></div>
                            <div class="progress-thin"><div class="bar"></div></div>
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>

        <section class="card" id="registration_usage" data-url="{{ route('admin.dashboard.registration.chart', [], false) }}">
            <div class="card-header">
                <h2 class="card-title">{{ __('views.admin.dashboard.sub_title_2') }}</h2>
            </div>
            <div class="card-body">
                <div class="alert alert-error" data-error role="alert" hidden>{{ __('views.admin.dashboard.load_error') }}</div>
                <p class="chart-note muted" data-note hidden>{{ __('views.admin.dashboard.one_source') }}</p>
                <div class="chart-box-small" data-chart role="img" aria-label="{{ __('views.admin.dashboard.sub_title_2') }}"></div>
            </div>
            <div class="table-responsive" tabindex="0">
                <table class="table">
                    <thead>
                    <tr>
                        <th>{{ __('views.admin.dashboard.sub_title_3') }}</th>
                        <th>{{ __('views.admin.dashboard.sub_title_4') }}</th>
                        <th>{{ __('views.admin.dashboard.share') }}</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($sources as $source => $name)
                        <tr data-source="{{ $source }}" data-label="{{ $name }}">
                            <td><span class="swatch" aria-hidden="true"></span>{{ $name }}</td>
                            <td data-count>–</td>
                            <td data-share>–</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </section>
        </div>
    </div>
    @else
    <div class="row col-2">
        <section class="card" id="registration_usage" data-url="{{ route('admin.dashboard.registration.chart', [], false) }}">
            <div class="card-header">
                <h2 class="card-title">{{ __('views.admin.dashboard.sub_title_2') }}</h2>
            </div>
            <div class="card-body">
                <div class="alert alert-error" data-error role="alert" hidden>{{ __('views.admin.dashboard.load_error') }}</div>
                <p class="chart-note muted" data-note hidden>{{ __('views.admin.dashboard.one_source') }}</p>
                <div class="chart-box-small" data-chart role="img" aria-label="{{ __('views.admin.dashboard.sub_title_2') }}"></div>
            </div>
            <div class="table-responsive" tabindex="0">
                <table class="table">
                    <thead>
                    <tr>
                        <th>{{ __('views.admin.dashboard.sub_title_3') }}</th>
                        <th>{{ __('views.admin.dashboard.sub_title_4') }}</th>
                        <th>{{ __('views.admin.dashboard.share') }}</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($sources as $source => $name)
                        <tr data-source="{{ $source }}" data-label="{{ $name }}">
                            <td><span class="swatch" aria-hidden="true"></span>{{ $name }}</td>
                            <td data-count>–</td>
                            <td data-share>–</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    </div>
    @endcan

    <x-tour name="dashboard" :steps="[
        ['element' => '#doctor', 'title' => __('views.tour.dashboard.doctor.title'), 'description' => __('views.tour.dashboard.doctor.description')],
        ['element' => '#summary', 'title' => __('views.tour.dashboard.summary.title'), 'description' => __('views.tour.dashboard.summary.description')],
        ['element' => '#recent_users', 'title' => __('views.tour.dashboard.recent_users.title'), 'description' => __('views.tour.dashboard.recent_users.description')],
        ['element' => '#recent_activity', 'title' => __('views.tour.dashboard.activity.title'), 'description' => __('views.tour.dashboard.activity.description')],
        ['element' => '#log_activity', 'title' => __('views.tour.dashboard.logs.title'), 'description' => __('views.tour.dashboard.logs.description')],
        ['element' => '#registration_usage', 'title' => __('views.tour.dashboard.signins.title'), 'description' => __('views.tour.dashboard.signins.description')],
    ]" :beacons="$doctorFailures->isNotEmpty() ? [['element' => '#doctor', 'title' => __('views.tour.tip.doctor.title'), 'description' => __('views.tour.tip.doctor.description')]] : []" />
@endsection

@push('head')
    @vite('resources/js/dashboard.js')
@endpush
