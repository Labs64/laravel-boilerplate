@extends('layouts.shell')

@section('title', __('views.announcements.title'))

@section('page-header')
    <div class="page-header">
        <div class="page-header-row">
            <h1 class="page-title">{{ __('views.announcements.title') }}</h1>
            @can('announcements.manage')
                <div class="page-actions">
                    <a class="btn btn-outline btn-sm" href="{{ route('admin.announcements.index') }}">{{ __('views.navigation.manage_announcements') }}</a>
                    <a class="btn btn-primary btn-sm" href="{{ route('admin.announcements.create') }}">{{ __('views.admin.announcements.create') }}</a>
                </div>
            @endcan
        </div>
        <p class="page-subtitle">{{ __('views.announcements.subtitle') }}</p>
    </div>
@endsection

@section('content')
    @if($announcements->isEmpty())
        <section class="card announcements-empty">
            <div class="card-body">
                <span class="announcements-empty-icon" aria-hidden="true"><x-icon name="megaphone" width="24" height="24" /></span>
                <p class="announcements-empty-title">{{ __('views.announcements.empty') }}</p>
                @can('announcements.manage')
                    <p class="muted">{{ __('views.announcements.write_first') }}</p>
                    <a class="btn btn-primary btn-sm" href="{{ route('admin.announcements.create') }}">{{ __('views.admin.announcements.create') }}</a>
                @else
                    <p class="muted">{{ __('views.announcements.empty_reader') }}</p>
                @endcan
            </div>
        </section>
    @else
        <div class="announcement-feed">
            @foreach($announcements as $announcement)
                <article class="card announcement-entry" id="announcement-{{ $announcement->id }}">
                    @include('partials.announcement-date', ['date' => $announcement->created_at])
                    <div class="announcement-content">
                        <header>
                            <h2>{{ $announcement->title }}</h2>
                            @if($announcement->created_at->gt(now()->subDays(7)))
                                <span class="badge-new">{{ __('views.announcements.new') }}</span>
                            @endif
                        </header>
                        <p class="item-meta">{{ $announcement->created_at->diffForHumans() }}</p>
                        <div class="announcement-body">{{ $announcement->body }}</div>
                    </div>
                    @can('announcements.manage')
                        <a class="btn btn-ghost btn-sm announcement-edit" href="{{ route('admin.announcements.edit', $announcement) }}" aria-label="{{ __('views.admin.announcements.edit') }}: {{ $announcement->title }}"><x-icon name="edit" /></a>
                    @endcan
                </article>
            @endforeach
        </div>
        @if($announcements->hasPages())
            <div class="mt-3">{{ $announcements->links('partials.pagination') }}</div>
        @endif
    @endif
@endsection
