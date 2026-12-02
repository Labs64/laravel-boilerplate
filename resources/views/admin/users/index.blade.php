@extends('admin.layouts.admin')

@section('title', __('views.admin.users.index.title'))

@section('content')
    @include('admin.users.invite-link')

    <div class="card">
        <div class="card-header table-tools">
            <x-search :label="__('views.admin.users.index.search')" />
            <a class="btn btn-primary btn-sm" href="{{ route('admin.users.create') }}">{{ __('views.admin.users.index.create') }}</a>
        </div>
        <div class="table-responsive">
            <table class="table">
                <thead>
                <tr>
                    <th>@sortablelink('email', __('views.admin.users.index.table_header_0'), ['page' => $users->currentPage()])</th>
                    <th>@sortablelink('name', __('views.admin.users.index.table_header_1'), ['page' => $users->currentPage()])</th>
                    <th>{{ __('views.admin.users.index.table_header_2') }}</th>
                    <th>@sortablelink('active', __('views.admin.users.index.table_header_3'), ['page' => $users->currentPage()])</th>
                    <th>@sortablelink('confirmed', __('views.admin.users.index.table_header_4'), ['page' => $users->currentPage()])</th>
                    <th>@sortablelink('created_at', __('views.admin.users.index.table_header_5'), ['page' => $users->currentPage()])</th>
                    <th>@sortablelink('updated_at', __('views.admin.users.index.table_header_6'), ['page' => $users->currentPage()])</th>
                    <th>@sortablelink('last_login', __('views.admin.users.index.table_header_7'), ['page' => $users->currentPage()])</th>
                    <th><span class="visually-hidden">{{ __('views.admin.users.index.actions') }}</span></th>
                </tr>
                </thead>
                <tbody>
                @forelse($users as $user)
                    <tr>
                        <td>{{ $user->email }}</td>
                        <td>{{ $user->name }}</td>
                        <td>{{ $user->roles->pluck('name')->implode(', ') }}</td>
                        <td><x-status :on="$user->active" :yes="__('views.admin.users.index.active')" :no="__('views.admin.users.index.inactive')" /></td>
                        <td><x-status :on="$user->confirmed" :yes="__('views.admin.users.index.confirmed')" :no="__('views.admin.users.index.not_confirmed')" off="yellow" /></td>
                        <td>{{ $user->created_at }}</td>
                        <td>{{ $user->updated_at }}</td>
                        <td>{{ $user->last_login ?? __('views.admin.users.show.never') }}</td>
                        <td>
                            <div class="row-actions">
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
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr class="empty-row">
                        <td colspan="9">{{ __('views.admin.users.index.empty_search') }}</td>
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
    ]" />
@endsection
