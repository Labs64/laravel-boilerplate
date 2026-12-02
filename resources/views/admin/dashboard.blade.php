@extends('admin.layouts.admin')

@section('title', __('views.admin.dashboard.title'))

@php
    $levels = collect(\App\Support\LogStats::LEVELS)
        ->mapWithKeys(fn ($level, $i) => [$level => __("views.admin.dashboard.log_level_{$i}")]);
    $levelColors = ['#b71c1c', '#d32f2f', '#f44336', '#ff5722', '#ff9100', '#4caf50', '#1976d2', '#90caf9'];
    $sources = [
        'registration_form' => [__('views.admin.dashboard.source_0'), '#0f7d68'],
        'google' => [__('views.admin.dashboard.source_1'), '#d63939'],
        'facebook' => [__('views.admin.dashboard.source_2'), '#066fd1'],
        'twitter' => [__('views.admin.dashboard.source_3'), '#4299e1'],
    ];
@endphp

@section('content')
    <div class="row col-4" id="summary">
        <x-stat :label="__('views.admin.dashboard.users')" icon="users">
            {{ $counts['users'] }}
            <small class="page-subtitle">{{ __('views.admin.dashboard.users_new', ['count' => $counts['users_new']]) }}</small>
        </x-stat>
        @php($attention = $counts['users_unconfirmed'] + $counts['users_inactive'])
        <x-stat :label="__('views.admin.dashboard.attention')" icon="user-off" :tone="$attention ? 'yellow' : 'green'">
            {{ $attention }}
            <small class="page-subtitle">{{ $attention ? __('views.admin.dashboard.attention_detail', ['unconfirmed' => $counts['users_unconfirmed'], 'inactive' => $counts['users_inactive']]) : __('views.admin.dashboard.attention_none') }}</small>
        </x-stat>
        <x-stat :label="__('views.admin.dashboard.memberships')" icon="star" tone="purple">
            {{ $counts['memberships'] }}
            <small class="page-subtitle">{{ __('views.admin.dashboard.memberships_detail') }}</small>
        </x-stat>
        <x-stat :label="__('views.admin.dashboard.two_factor_short')" icon="shield" tone="blue">
            {{ $counts['users'] ? round($counts['two_factor'] / $counts['users'] * 100) : 0 }}%
            <small class="page-subtitle">{{ __('views.admin.dashboard.two_factor_detail', ['count' => $counts['two_factor'], 'total' => $counts['users']]) }}</small>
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
            <div class="card-header" style="flex-wrap: wrap; gap: 12px">
                <h2 class="card-title">{{ __('views.admin.dashboard.sub_title_0') }}</h2>
                <div class="range-controls">
                    <select class="form-control" data-range-preset aria-label="{{ __('views.admin.dashboard.range') }}" style="width: auto; height: 32px">
                        <option value="week">{{ __('views.admin.dashboard.last_7_days') }}</option>
                        <option value="month">{{ __('views.admin.dashboard.last_30_days') }}</option>
                        <option value="this-month">{{ __('views.admin.dashboard.this_month') }}</option>
                        <option value="last-month">{{ __('views.admin.dashboard.last_month') }}</option>
                        <option value="custom">{{ __('views.admin.dashboard.custom') }}</option>
                    </select>
                    <label>{{ __('views.admin.dashboard.from') }}
                        <input class="form-control" type="date" data-range-from value="{{ now()->subDays(6)->toDateString() }}" max="{{ now()->toDateString() }}">
                    </label>
                    <label>{{ __('views.admin.dashboard.to') }}
                        <input class="form-control" type="date" data-range-to value="{{ now()->toDateString() }}">
                    </label>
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
                            <div class="progress-thin"><div class="bar" style="background: {{ $levelColors[$loop->index] }}"></div></div>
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
            <div class="table-responsive">
                <table class="table">
                    <thead>
                    <tr>
                        <th>{{ __('views.admin.dashboard.sub_title_3') }}</th>
                        <th>{{ __('views.admin.dashboard.sub_title_4') }}</th>
                        <th>{{ __('views.admin.dashboard.share') }}</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($sources as $source => [$name, $color])
                        <tr data-source="{{ $source }}" data-label="{{ $name }}" data-color="{{ $color }}">
                            <td><span aria-hidden="true" style="display: inline-block; width: 10px; height: 10px; border-radius: 3px; margin-inline-end: 8px; background: {{ $color }}"></span>{{ $name }}</td>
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
            <div class="table-responsive">
                <table class="table">
                    <thead>
                    <tr>
                        <th>{{ __('views.admin.dashboard.sub_title_3') }}</th>
                        <th>{{ __('views.admin.dashboard.sub_title_4') }}</th>
                        <th>{{ __('views.admin.dashboard.share') }}</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($sources as $source => [$name, $color])
                        <tr data-source="{{ $source }}" data-label="{{ $name }}" data-color="{{ $color }}">
                            <td><span aria-hidden="true" style="display: inline-block; width: 10px; height: 10px; border-radius: 3px; margin-inline-end: 8px; background: {{ $color }}"></span>{{ $name }}</td>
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
        ['element' => '#summary', 'title' => __('views.tour.summary.title'), 'description' => __('views.tour.summary.description')],
        ['element' => '#recent_users', 'title' => __('views.tour.recent_users.title'), 'description' => __('views.tour.recent_users.description')],
        ['element' => '#log_levels', 'title' => __('views.tour.levels.title'), 'description' => __('views.tour.levels.description')],
    ]" />
@endsection

@push('head')
    @vite('resources/js/dashboard.js')
@endpush
