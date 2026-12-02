@extends('admin.layouts.admin')

@section('title', __('views.admin.roles.title'))

@section('page-header')
    <div class="page-header">
        <div class="page-header-row">
            <div>
                <h1 class="page-title">{{ __('views.admin.roles.title') }}</h1>
                <p class="page-subtitle">{{ __('views.admin.roles.intro') }}</p>
            </div>
            <a class="btn btn-primary" href="{{ route('admin.roles.create') }}">{{ __('views.admin.roles.create') }}</a>
        </div>
    </div>
@endsection

@section('content')
    <div class="card">
        <div class="card-header table-tools">
            <x-search :label="__('views.admin.roles.search')" />
            <span class="muted text-small">{{ trans_choice('views.admin.roles.count', $roles->count()) }}</span>
        </div>
        @if($permission)
            <div class="filter-banner">
                <span>{{ __('views.admin.roles.filtered', ['permission' => $permission]) }}</span>
                <a class="btn btn-ghost btn-sm" href="{{ route('admin.roles.index') }}">{{ __('views.admin.roles.clear_filter') }}</a>
            </div>
        @endif

        <ul class="role-list">
            @forelse($roles as $role)
                <li class="role-row">
                    <div class="role-main">
                        <a class="role-name" href="{{ route('admin.roles.edit', $role) }}">{{ $role->name }}</a>
                        @if($role->isProtected())
                            <span class="chip">{{ __('views.admin.roles.built_in') }}</span>
                        @endif
                        @if($role->description)
                            <p class="muted">{{ $role->description }}</p>
                        @endif
                        <div class="chips">
                            @if($role->name === 'administrator')
                                <span class="chip chip-strong">{{ __('views.admin.roles.everything') }}</span>
                            @else
                                @forelse(array_slice($role->summary, 0, 6) as $group)
                                    <span class="chip">{{ $group['label'] }} <span class="chip-detail">{{ $group['level'] ? __('permissions.levels.'.$group['level']) : __('views.admin.roles.of', ['granted' => $group['granted'], 'total' => $group['total']]) }}</span></span>
                                @empty
                                    <span class="muted text-small">{{ __('views.admin.roles.no_permissions') }}</span>
                                @endforelse
                                @if(count($role->summary) > 6)
                                    <a class="chip chip-more" href="{{ route('admin.roles.edit', $role) }}#permissions">{{ __('views.admin.roles.more_groups', ['count' => count($role->summary) - 6]) }}</a>
                                @endif
                            @endif
                        </div>
                    </div>
                    <div class="role-meta">
                        <span class="num">{{ trans_choice('views.admin.roles.people', $role->users_count) }}</span>
                        <div class="row-actions">
                            <a class="btn btn-outline btn-sm" href="{{ route('admin.roles.edit', $role) }}">{{ __('views.admin.roles.open') }}</a>
                            @unless($role->name === 'administrator')
                                <form method="POST" action="{{ route('admin.roles.duplicate', $role) }}">
                                    @csrf
                                    <button class="btn btn-ghost btn-sm" type="submit">{{ __('views.admin.roles.duplicate') }}</button>
                                </form>
                            @endunless
                        </div>
                    </div>
                </li>
            @empty
                <li class="role-row muted">{{ __('views.admin.roles.none_found') }}</li>
            @endforelse
        </ul>
    </div>
@endsection
