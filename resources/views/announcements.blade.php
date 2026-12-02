@extends('layouts.shell')

@section('title', __('views.announcements.title'))

@section('content')
    <section class="card">
        <div class="card-body">
            @forelse($announcements as $announcement)
                <article class="announcement">
                    <h2>{{ $announcement->title }}</h2>
                    <div class="item-meta">{{ $announcement->created_at->isoFormat('LL') }}</div>
                    <p>{{ $announcement->body }}</p>
                </article>
            @empty
                <p class="muted">{{ __('views.announcements.empty') }}</p>
            @endforelse
        </div>
        @if($announcements->hasPages())
            <div class="card-footer">{{ $announcements->links('partials.pagination') }}</div>
        @endif
    </section>
@endsection
