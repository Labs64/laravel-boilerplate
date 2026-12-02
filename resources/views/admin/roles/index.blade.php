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
        </div>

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
                                @forelse($role->permissions ?? [] as $permission)
                                    <span class="chip">{{ __((config('permissions.list')[$permission] ?? $permission)) }}</span>
                                @empty
                                    <span class="muted text-small">{{ __('views.admin.roles.no_permissions') }}</span>
                                @endforelse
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
