@extends('admin.layouts.admin')

@section('title', __('views.admin.roles.title'))

@php
    // Links of the list keep the other choices.
    $link = fn (array $change) => route('admin.roles.index', array_filter(array_merge(request()->only(['q', 'show', 'sort', 'permission']), $change), fn ($value) => $value !== null && $value !== ''));
@endphp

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
    <div class="card" data-filter-list>
        <div class="card-header role-tools">
            <form method="GET" class="list-search" role="search">
                @foreach(request()->only(['show', 'sort', 'permission']) as $key => $value)
                    <input type="hidden" name="{{ $key }}" value="{{ is_string($value) ? $value : '' }}">
                @endforeach
                <label class="perm-search">
                    <x-icon name="search" width="15" height="15" />
                    <span class="visually-hidden">{{ __('views.admin.roles.search') }}</span>
                    <input class="form-control" type="search" name="q" value="{{ $search }}" placeholder="{{ __('views.admin.roles.search') }}" data-filter-input data-shortcut="/" autocomplete="off">
                </label>
            </form>
            <nav class="filter-chips" aria-label="{{ __('views.admin.roles.filters') }}">
                <a class="filter-chip" href="{{ $link(['show' => null]) }}" @if(! $show) aria-current="true" @endif>{{ __('views.admin.roles.filter.all') }}</a>
                @foreach($filters as $filter)
                    <a class="filter-chip" href="{{ $link(['show' => $filter]) }}" @if($show === $filter) aria-current="true" @endif>
                        @if($filter === 'sensitive')<x-icon name="alert" width="13" height="13" class="icon sensitive-mark" />@endif
                        {{ __("views.admin.roles.filter.{$filter}") }} <span class="num">{{ $counts[$filter] }}</span>
                    </a>
                @endforeach
            </nav>
        </div>

        @if($permission)
            <div class="filter-banner">
                <span>{{ __('views.admin.roles.filtered', ['permission' => $permission]) }}</span>
                <a class="btn btn-ghost btn-sm" href="{{ route('admin.roles.index') }}">{{ __('views.admin.roles.clear_filter') }}</a>
            </div>
        @endif

        <div class="table-responsive" tabindex="0">
            <table class="table role-table">
                <thead>
                <tr>
                    <th scope="col" @if($sort === 'name') aria-sort="ascending" @endif><a href="{{ $link(['sort' => null]) }}">{{ __('views.admin.roles.name') }}</a></th>
                    <th scope="col">{{ __('views.admin.roles.access') }}</th>
                    <th scope="col" class="role-people-col" @if($sort === 'people') aria-sort="descending" @endif><a href="{{ $link(['sort' => 'people']) }}">{{ __('views.admin.roles.people_column') }}</a></th>
                    <th scope="col"><span class="visually-hidden">{{ __('views.admin.users.index.actions') }}</span></th>
                </tr>
                </thead>
                <tbody>
                @forelse($rows as $row)
                    @php $role = $row['role']; @endphp
                    <tr data-role-row="{{ $role->name }}" data-filter-item="{{ Str::lower($role->name.' '.$role->description) }}" @class(['is-muted' => $row['unused']])>
                        <td class="wrap role-cell">
                            <a class="role-name" href="{{ route('admin.roles.edit', $role) }}">{{ $role->name }}</a>
                            @if($row['built_in'])<span class="chip" title="{{ __('views.admin.roles.built_in_hint') }}">{{ __('views.admin.roles.built_in') }}</span>@endif
                            @if($role->description)<small class="muted role-description">{{ $role->description }}</small>@endif
                        </td>
                        <td class="wrap">
                            <div class="chips mt-0">
                                @if($row['administrator'])
                                    <span class="chip chip-strong">{{ __('views.admin.roles.everything') }}</span>
                                @else
                                    @if($row['sensitive'])
                                        <span class="chip chip-sensitive" title="{{ implode(', ', array_map(fn ($key) => __(config('permissions.list')[$key]), $row['sensitive'])) }}"><x-icon name="alert" width="12" height="12" /> {{ trans_choice('views.admin.roles.sensitive_count', count($row['sensitive'])) }}</span>
                                    @endif
                                    @if($row['plan'])<span class="chip chip-plan">{{ __('views.admin.roles.needs_plan') }}</span>@endif
                                    @forelse(array_slice($row['summary'], 0, 4) as $group)
                                        <span class="chip">{{ $group['label'] }} <span class="chip-detail">{{ $group['level'] ? __('permissions.levels.'.$group['level']) : __('views.admin.roles.of', ['granted' => $group['granted'], 'total' => $group['total']]) }}</span></span>
                                    @empty
                                        <span class="muted text-small">{{ __('views.admin.roles.no_permissions') }}</span>
                                    @endforelse
                                    @if(count($row['summary']) > 4)
                                        <a class="chip chip-more" href="{{ route('admin.roles.edit', $role) }}#permissions">{{ __('views.admin.roles.more_groups', ['count' => count($row['summary']) - 4]) }}</a>
                                    @endif
                                @endif
                            </div>
                        </td>
                        <td class="role-people-col"><span class="num">{{ $role->users_count }}</span></td>
                        <td>
                            <div class="row-actions">
                                <a class="btn btn-outline btn-sm" href="{{ route('admin.roles.edit', $role) }}" aria-label="{{ __('views.admin.roles.open_named', ['name' => $role->name]) }}">{{ __('views.admin.roles.open') }}</a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="muted">{{ __('views.admin.roles.none_found') }}</td></tr>
                @endforelse
                <tr data-filter-empty hidden><td colspan="4" class="muted">{{ __('views.admin.roles.none_found') }}</td></tr>
                </tbody>
            </table>
        </div>
    </div>

    <x-tour name="roles" :steps="[
        ['element' => '.role-table', 'title' => __('views.tour.roles.list.title'), 'description' => __('views.tour.roles.list.description')],
        ['element' => '.filter-chips', 'title' => __('views.tour.roles.filters.title'), 'description' => __('views.tour.roles.filters.description')],
        ['element' => '.page-header .btn-primary', 'title' => __('views.tour.roles.create.title'), 'description' => __('views.tour.roles.create.description')],
    ]" />
@endsection
