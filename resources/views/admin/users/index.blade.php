@extends('admin.layouts.admin')

@section('title', __('views.admin.users.index.title'))

@section('content')
    @include('admin.users.invite-link')

    <div class="card">
        <div class="card-header table-tools">
            <nav class="users-filter" aria-label="{{ __('views.admin.users.index.filter') }}">
                <a href="{{ route('admin.users', array_filter(['q' => request('q')])) }}" @if(! $showingDeleted) aria-current="page" @endif>{{ __('views.admin.users.index.filter_current') }}</a>
                <a href="{{ route('admin.users', array_filter(['deleted' => 1, 'q' => request('q')])) }}" @if($showingDeleted) aria-current="page" @endif>{{ __('views.admin.users.index.filter_deleted', ['count' => $deletedCount]) }}</a>
            </nav>
            <span class="muted text-small table-count">{{ __('views.admin.users.index.count', ['count' => $users->total()]) }}</span>
            <x-search :label="__('views.admin.users.index.search')" />
            <a class="btn btn-primary btn-sm" href="{{ route('admin.users.create') }}">{{ __('views.admin.users.index.create') }}</a>
        </div>
        @if($showingDeleted)
            <p class="muted text-small users-deleted-hint">{{ __('views.admin.users.index.deleted_hint') }}</p>
        @endif
        <div class="table-responsive" tabindex="0">
            <table class="table">
                <thead>
                <tr>
                    <th>@sortablelink('name', __('views.admin.users.index.user'), ['page' => $users->currentPage()])</th>
                    <th>{{ __('views.admin.users.index.table_header_2') }}</th>
                    <th>@sortablelink('active', __('views.admin.users.index.table_header_3'), ['page' => $users->currentPage()])</th>
                    <th>@sortablelink('last_login', __('views.admin.users.index.table_header_7'), ['page' => $users->currentPage()])</th>
                    <th>@sortablelink('created_at', __('views.admin.users.index.table_header_5'), ['page' => $users->currentPage()])</th>
                    <th><span class="visually-hidden">{{ __('views.admin.users.index.actions') }}</span></th>
                </tr>
                </thead>
                <tbody>
                @forelse($users as $user)
                    <tr>
                        <td>
                            <span class="cell-person">
                                @if($showingDeleted)
                                    <strong>{{ $user->name }}</strong>
                                @else
                                    <a href="{{ route('admin.users.show', [$user->id]) }}">{{ $user->name }}</a>
                                @endif
                                <small class="muted">{{ $user->email }}</small>
                            </span>
                        </td>
                        <td>
                            <span class="chips chips-inline">
                                @foreach($user->roles as $role)
                                    <span class="chip">{{ $role->name }}</span>
                                @endforeach
                            </span>
                        </td>
                        <td>
                            @if(! $user->active)
                                <x-status :on="false" yes="" :no="__('views.admin.users.index.inactive')" />
                            @elseif(! $user->confirmed)
                                <x-status :on="false" yes="" :no="__('views.admin.users.index.not_confirmed')" off="yellow" />
                            @else
                                <x-status :on="true" :yes="__('views.admin.users.index.active')" no="" />
                            @endif
                        </td>
                        <td class="cell-date">
                            @if($user->last_login)
                                <time datetime="{{ $user->last_login->toIso8601String() }}" title="{{ $user->last_login->isoFormat('LLL') }}">{{ $user->last_login->diffForHumans() }}</time>
                            @else
                                <span class="muted">{{ __('views.admin.users.show.never') }}</span>
                            @endif
                        </td>
                        <td class="cell-date">
                            <time datetime="{{ $user->created_at?->toIso8601String() }}" title="{{ $user->created_at?->isoFormat('LLL') }}">{{ $user->created_at?->isoFormat('ll') }}</time>
                        </td>
                        <td>
                            <div class="row-actions">
                                @if($showingDeleted)
                                <form method="POST" action="{{ route('admin.users.restore-user', [$user->id]) }}">
                                    @csrf
                                    <button type="submit" class="btn btn-outline btn-sm" aria-label="{{ __('views.admin.users.index.restore') }} {{ $user->email }}">
                                        <x-icon name="restore" />
                                        {{ __('views.admin.users.index.restore') }}
                                    </button>
                                </form>
                                @else
                                <a class="btn btn-outline btn-sm" href="{{ route('admin.users.show', [$user->id]) }}" title="{{ __('views.admin.users.index.show') }}" aria-label="{{ __('views.admin.users.index.show') }} {{ $user->email }}">
                                    <x-icon name="eye" />
                                </a>
                                <a class="btn btn-outline btn-sm" href="{{ route('admin.users.edit', [$user->id]) }}" title="{{ __('views.admin.users.index.edit') }}" aria-label="{{ __('views.admin.users.index.edit') }} {{ $user->email }}">
                                    <x-icon name="edit" />
                                </a>
                                @if(auth()->user()->hasRole('administrator') && !$user->hasRole('administrator'))
                                    <form method="POST" action="{{ route('admin.users.impersonate', [$user->id]) }}">
                                        @csrf
                                        <button type="submit" class="btn btn-outline btn-sm" title="{{ __('views.admin.users.index.impersonate') }}" aria-label="{{ __('views.admin.users.index.impersonate') }} {{ $user->email }}">
                                            <x-icon name="user-check" />
                                        </button>
                                    </form>
                                @endif
                                @if(!$user->hasRole('administrator'))
                                    <form method="POST" action="{{ route('admin.users.destroy', [$user->id]) }}"
                                          data-confirm-title="{{ __('views.admin.users.index.delete_title') }}"
                                          data-confirm="{{ __('views.admin.users.index.delete_body', ['email' => $user->email]) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-outline btn-sm text-red" title="{{ __('views.admin.users.index.delete') }}" aria-label="{{ __('views.admin.users.index.delete') }} {{ $user->email }}">
                                            <x-icon name="trash" />
                                        </button>
                                    </form>
                                @endif
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr class="empty-row">
                        <td colspan="6">{{ request('q') ? __('views.admin.users.index.empty_search') : ($showingDeleted ? __('views.admin.users.index.empty_restore') : __('views.admin.users.index.empty_search')) }}</td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $users->appends(request()->except('page'))->links() }}
    </div>

    <x-tour name="users" :steps="[
        ['element' => '.list-search', 'title' => __('views.tour.users.search.title'), 'description' => __('views.tour.users.search.description')],
        ['element' => '.table-tools .btn-primary', 'title' => __('views.tour.users.add.title'), 'description' => __('views.tour.users.add.description')],
        ['element' => '.table-responsive', 'title' => __('views.tour.users.list.title'), 'description' => __('views.tour.users.list.description')],
        ['element' => '.row-actions', 'title' => __('views.tour.users.actions.title'), 'description' => __('views.tour.users.actions.description')],
    ]" />
@endsection
