@extends('layouts.shell')

@section('title', __('views.home.title'))

@section('page-header')
    <div class="page-header">
        <h1 class="page-title">{{ __('views.home.greeting', ['name' => $user->name]) }}</h1>
        <p class="page-subtitle">{{ __('views.home.intro') }}</p>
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
                            <article class="announcement">
                                <h3><a href="{{ route('announcements') }}">{{ $announcement->title }}</a></h3>
                                <div class="item-meta">{{ $announcement->created_at->isoFormat('LL') }}</div>
                                <p>{{ \Illuminate\Support\Str::words($announcement->body, 32) }}</p>
                            </article>
                        @empty
                            <p class="muted">{{ __('views.announcements.empty') }}</p>
                        @endforelse
                    </div>
                </section>
            @endcan
        </div>

        <div class="stack">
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

            <section class="card" id="home-security">
                <div class="card-header">
                    <h2 class="card-title">{{ __('views.home.security') }}</h2>
                    <a class="btn btn-ghost btn-sm" href="{{ route('account') }}">{{ __('views.home.manage_account') }}</a>
                </div>
                <div class="card-body">
                    <ul class="item-list">
                        @foreach(['confirmed', 'two_factor', 'passkeys'] as $check)
                            <li>
                                <span class="item-main">
                                    <a href="{{ route('account') }}#{{ $check === 'confirmed' ? 'group-profile' : 'group-security' }}">{{ __("views.home.security_{$check}") }}</a>
                                </span>
                                <x-status :on="$security[$check]" :yes="__('views.home.done')" :no="__('views.home.not_yet')" off="yellow" />
                            </li>
                        @endforeach
                    </ul>
                </div>
            </section>

            @if($administration)
                <section class="card" id="home-admin">
                    <div class="card-header"><h2 class="card-title">{{ __('views.home.administration') }}</h2></div>
                    <div class="card-body">
                        <p class="muted">{{ __('views.home.administration_note') }}</p>
                        @if($attention)
                            <p class="mt-3"><a class="icon-link" href="{{ route('admin.users') }}"><x-status :on="false" yes="" :no="__('views.home.attention', ['count' => $attention])" off="yellow" /></a></p>
                        @endif
                        <a class="btn btn-outline btn-sm mt-3" href="{{ $administration[0]['href'] }}">{{ __('views.home.open_administration') }}</a>
                    </div>
                </section>
            @endif
        </div>
    </div>

    <x-tour name="home" :steps="[
        ['element' => '#home-areas', 'title' => __('views.tour.home.areas.title'), 'description' => __('views.tour.home.areas.description')],
        ['element' => '#home-membership', 'title' => __('views.tour.home.membership.title'), 'description' => __('views.tour.home.membership.description')],
        ['element' => '#home-security', 'title' => __('views.tour.home.security.title'), 'description' => __('views.tour.home.security.description')],
        ...($administration ? [['element' => '#home-admin', 'title' => __('views.tour.home.admin.title'), 'description' => __('views.tour.home.admin.description')]] : []),
        ['element' => '#home-announcements', 'title' => __('views.tour.home.announcements.title'), 'description' => __('views.tour.home.announcements.description')],
        ['element' => '.palette-button', 'title' => __('views.tour.home.palette.title'), 'description' => __('views.tour.home.palette.description')],
    ]" :beacons="array_values(array_filter([$security['two_factor'] ? null : ['element' => '#home-security', 'title' => __('views.tour.tip.two_factor.title'), 'description' => __('views.tour.tip.two_factor.description')], $attention ? ['element' => '#home-admin', 'title' => __('views.tour.tip.attention.title'), 'description' => __('views.tour.tip.attention.description')] : null]))" />
@endsection
