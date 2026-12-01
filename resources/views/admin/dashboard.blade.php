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
        <x-stat :label="__('views.admin.dashboard.count_0')" icon="users">{{ $counts['users'] }}</x-stat>

        @foreach([['count_1', 'user-check', 'blue', 'users_unconfirmed'], ['count_2', 'user-off', 'yellow', 'users_inactive']] as [$label, $icon, $tone, $key])
            <x-stat :label="__('views.admin.dashboard.'.$label)" :icon="$icon" :tone="$tone" class="pair">
                <span class="text-green">{{ $counts['users'] - $counts[$key] }}</span>
                <span class="sep">/</span>
                <span class="text-red">{{ $counts[$key] }}</span>
            </x-stat>
        @endforeach

        <x-stat :label="__('views.admin.dashboard.count_3')" icon="lock" tone="purple">{{ $counts['protected_pages'] }}</x-stat>
    </div>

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
                <div class="chart-box" data-chart role="img" aria-label="{{ __('views.admin.dashboard.sub_title_0') }}"></div>
            </div>
        </section>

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
    </div>

    <div class="row col-2">
        <section class="card" id="registration_usage" data-url="{{ route('admin.dashboard.registration.chart', [], false) }}">
            <div class="card-header">
                <h2 class="card-title">{{ __('views.admin.dashboard.sub_title_2') }}</h2>
            </div>
            <div class="card-body">
                <div class="alert alert-error" data-error role="alert" hidden>{{ __('views.admin.dashboard.load_error') }}</div>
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

    <x-tour name="dashboard" :steps="[
        ['element' => '#summary', 'title' => __('views.tour.summary.title'), 'description' => __('views.tour.summary.description')],
        ['element' => '#log_levels', 'title' => __('views.tour.levels.title'), 'description' => __('views.tour.levels.description')],
    ]" />
@endsection

@push('head')
    @vite('resources/js/dashboard.js')
@endpush
