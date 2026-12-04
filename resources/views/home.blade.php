@extends('layouts.shell')

@section('title', __('views.home.title'))

@section('page-header')
    <div class="page-header">
        <h1 class="page-title">{{ __('views.home.greeting', ['name' => $user->name]) }}</h1>
        <p class="page-subtitle">{{ now()->isoFormat('dddd, LL') }} · {{ __('views.home.intro') }}</p>
    </div>
@endsection

@section('content')
    <div class="row col-8-4">
        <div class="stack">
            <section class="card" id="home-areas">
                <div class="card-header"><h2 class="card-title">{{ __('views.home.areas') }}</h2></div>
                <div class="card-body">
                    @if($areas)
                        <div class="area-grid">
                            @foreach($areas as $area)
                                <a class="area-card" href="{{ $area['href'] }}" @if($area['external']) target="_blank" rel="noopener" @endif>
                                    <x-icon name="chevron" class="area-go" />
                                    <span class="stat-icon teal"><x-icon :name="$area['icon']" /></span>
                                    <strong>{{ $area['label'] }} @if($area['needs_plan'])<span class="chip chip-plan">{{ __('views.home.needs_plan') }}</span>@endif</strong>
                                    @if($area['description'])
                                        <small>{{ $area['description'] }}</small>
                                    @endif
                                </a>
                            @endforeach
                        </div>
                    @else
                        <p class="muted">{{ __('views.home.no_areas') }}</p>
                    @endif
                </div>
            </section>

            @can('announcements.view')
                <section class="card" id="home-announcements">
                    <div class="card-header">
                        <h2 class="card-title">{{ __('views.home.announcements') }}</h2>
                        <a class="btn btn-ghost btn-sm" href="{{ route('announcements') }}">{{ __('views.home.all_announcements') }}</a>
                    </div>
                    <div class="card-body">
                        @forelse($announcements as $announcement)
                            <article class="announcement announcement-compact">
                                @include('partials.announcement-date', ['date' => $announcement->created_at])
                                <div class="announcement-content">
                                    <h3>
                                        <a href="{{ route('announcements') }}#announcement-{{ $announcement->id }}">{{ $announcement->title }}</a>
                                        @if($announcement->created_at->gt(now()->subDays(7)))
                                            <span class="badge-new">{{ __('views.announcements.new') }}</span>
                                        @endif
                                    </h3>
                                    <p>{{ \Illuminate\Support\Str::words($announcement->body, 32) }}</p>
                                </div>
                            </article>
                        @empty
                            <p class="muted">{{ __('views.announcements.empty') }}</p>
                        @endforelse
                    </div>
                </section>
            @endcan
        </div>

        <div class="stack">

            @php($steps = ['confirmed' => 'group-profile', 'two_factor' => 'group-security', 'passkeys' => 'group-security'])
            @php($done = count(array_filter(array_intersect_key($security, $steps))))
            @if($done < count($steps))
                <section class="card setup-card" id="home-setup">
                    <div class="card-header">
                        <h2 class="card-title">{{ __('views.home.setup.title') }}</h2>
                        <span class="muted text-small">{{ __('views.home.setup.progress', ['done' => $done, 'total' => count($steps)]) }}</span>
                    </div>
                    <div class="card-body">
                        <span class="meter meter-lg" role="progressbar" aria-valuemin="0" aria-valuemax="{{ count($steps) }}" aria-valuenow="{{ $done }}" aria-label="{{ __('views.home.setup.title') }}"><span style="width: {{ round($done / count($steps) * 100) }}%"></span></span>
                        <ol class="setup-steps">
                            @foreach($steps as $check => $anchor)
                                <li class="{{ $security[$check] ? 'is-done' : '' }}">
                                    <span class="setup-mark" aria-hidden="true">@if($security[$check])<x-icon name="check" />@endif</span>
                                    <span class="setup-text">
                                        <strong>{{ __("views.home.security_{$check}") }}</strong>
                                        @unless($security[$check])<small class="muted">{{ __("views.home.setup.{$check}_why") }}</small>@endunless
                                    </span>
                                    @if($security[$check])
                                        <span class="visually-hidden">{{ __('views.home.done') }}</span>
                                    @else
                                        <a class="btn btn-outline btn-sm" href="{{ route('account') }}#{{ $anchor }}">{{ __("views.home.setup.{$check}_action") }}</a>
                                    @endif
                                </li>
                            @endforeach
                        </ol>
                    </div>
                </section>
            @else
                <section class="card" id="home-security">
                    <div class="card-header">
                        <h2 class="card-title">{{ __('views.home.security') }}</h2>
                        <a class="btn btn-ghost btn-sm" href="{{ route('account') }}#group-security">{{ __('views.home.manage_account') }}</a>
                    </div>
                    <div class="card-body">
                        <p class="todo-clear"><x-icon name="shield" /> {{ __('views.home.setup.complete') }}</p>
                        <p class="muted text-small mt-2">{{ __('views.home.security_two_factor') }} · {{ __('views.home.security_passkeys') }}</p>
                    </div>
                </section>
            @endif

            @if(config('protection.enabled'))
            <section class="card" id="home-membership">
                <div class="card-header">
                    <h2 class="card-title">{{ __('views.membership.title') }}</h2>
                    <a class="btn btn-ghost btn-sm" href="{{ route('protection.membership') }}">{{ __('views.home.membership_details') }}</a>
                </div>
                <div class="card-body">
                    @include('partials.membership-status', ['status' => $membership])
                    @if($membership['required'] && $membership['valid'] === false)
                        <p class="mt-3"><a class="btn btn-primary" href="{{ route('protection.membership') }}">{{ __('views.home.choose_plan') }}</a></p>
                    @endif
                </div>
            </section>
            @endif

            @if($administration)
                <section class="card" id="home-admin">
                    <div class="card-header">
                        <h2 class="card-title">{{ __('views.home.administration') }}</h2>
                        <a class="btn btn-ghost btn-sm" href="{{ $administration[0]['href'] }}">{{ __('views.home.open_administration') }}</a>
                    </div>
                    <div class="card-body">
                        @include('partials.attention-list')
                        @include('partials.quick-actions')
                    </div>
                </section>
            @endif
        </div>
    </div>

    <x-tour name="home" :steps="[
        ['element' => '#home-areas', 'title' => __('views.tour.home.areas.title'), 'description' => __('views.tour.home.areas.description')],
        ['element' => '#home-membership', 'title' => __('views.tour.home.membership.title'), 'description' => __('views.tour.home.membership.description')],
        ['element' => $done < count($steps) ? '#home-setup' : '#home-security', 'title' => __('views.tour.home.security.title'), 'description' => __('views.tour.home.security.description')],
        ...($administration ? [['element' => '#home-admin', 'title' => __('views.tour.home.admin.title'), 'description' => __('views.tour.home.admin.description')]] : []),
        ['element' => '#home-announcements', 'title' => __('views.tour.home.announcements.title'), 'description' => __('views.tour.home.announcements.description')],
        ['element' => '.palette-button', 'title' => __('views.tour.home.palette.title'), 'description' => __('views.tour.home.palette.description')],
    ]" :beacons="array_values(array_filter([$security['two_factor'] ? null : ['element' => '#home-setup', 'title' => __('views.tour.tip.two_factor.title'), 'description' => __('views.tour.tip.two_factor.description')], $attention ? ['element' => '#home-admin', 'title' => __('views.tour.tip.attention.title'), 'description' => __('views.tour.tip.attention.description')] : null]))" />
@endsection
