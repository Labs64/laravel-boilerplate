@extends('layouts.app')

@section('body_attributes') data-shell="admin" @endsection

@section('page')
    <a class="skip-link" href="#content">{{ __('views.backend.section.header.skip') }}</a>

    @include('admin.sections.navigation')
    @include('admin.sections.header')

    <main class="main" id="content">
        <div class="page-wrapper">
            @section('page-header')
                <div class="page-header">
                    <div class="page-header-row">
                        <h1 class="page-title">@yield('title', __('views.admin.dashboard.title'))</h1>
                    </div>
                </div>
            @show

            @include('partials.flash')

            @yield('content')
        </div>

        @include('admin.sections.footer')
    </main>

    {{-- Data for resources/js: the pages of the command palette and translated texts. --}}
    <script type="application/json" id="admin-shell">{!! json_encode([
        'pages' => app(\App\Support\Menu::class)->pages(),
        'labels' => [
            'palette' => [
                'title' => __('views.palette.title'),
                'placeholder' => __('views.palette.placeholder'),
                'empty' => __('views.palette.empty'),
                'actions' => __('views.palette.actions'),
                'theme' => __('views.backend.section.header.toggle_theme'),
                'logout' => __('views.backend.section.header.menu_0'),
            ],
            'confirm' => [
                'title' => __('views.confirm.title'),
                'action' => __('views.admin.users.index.delete'),
                'cancel' => __('views.admin.users.edit.cancel'),
            ],
            'export' => __('views.table.export'),
        ],
    ], JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>

    <script type="application/json" id="guided-tour-steps">{!! json_encode([
        ['element' => '.guided-tour', 'title' => __('views.tour.start.title'), 'description' => __('views.tour.start.description')],
        ['element' => '#summary', 'title' => __('views.tour.summary.title'), 'description' => __('views.tour.summary.description')],
        ['element' => '#log_levels', 'title' => __('views.tour.levels.title'), 'description' => __('views.tour.levels.description')],
        ['title' => __('views.tour.about.title'), 'description' => __('views.tour.about.description')],
    ], JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
@endsection

@push('head')
    @vite('resources/js/admin.js')
@endpush
