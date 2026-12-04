{{--
    The application shell for every signed-in user: the sidebar from config/menu.php,
    which shows each user the areas their role may open, the top bar and the command
    palette. resources/views/admin/layouts/admin.blade.php extends it for the admin area.
--}}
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
                        <h1 class="page-title">@yield('title')</h1>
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
            // The texts of the tables of the CRUD screens; "_START_" and the like are filled in by DataTables.
            'tables' => [
                'search' => __('views.table.search_placeholder'),
                'searchLabel' => __('views.table.search_label'),
                'info' => __('views.table.info'),
                'infoEmpty' => __('views.table.info_empty'),
                'infoFiltered' => __('views.table.info_filtered'),
                'zeroRecords' => __('views.table.zero_records'),
                'emptyTable' => __('views.table.empty'),
                'processing' => __('views.table.processing'),
                'actions' => __('views.admin.users.index.actions'),
            ],
        ],
    ], JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>

    @stack('tour')
@endsection

@push('head')
    @vite('resources/js/admin.js')
@endpush
