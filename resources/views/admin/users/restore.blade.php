@extends('admin.layouts.admin')

@section('title', __('views.admin.users.index.title-restore'))

@section('content')
    <div class="card">
        <div class="card-header table-tools">
            <x-search :label="__('views.admin.users.index.search')" />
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
                        <td>
                            <div class="row-actions">
                                <form method="POST" action="{{ route('admin.users.restore-user', [$user->id]) }}">
                                    @csrf
                                    <button type="submit" class="btn btn-outline btn-sm" aria-label="{{ __('views.admin.users.index.restore') }} {{ $user->email }}">
                                        <x-icon name="restore" />
                                        {{ __('views.admin.users.index.restore') }}
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr class="empty-row">
                        <td colspan="8">{{ request('q') ? __('views.admin.users.index.empty_search') : __('views.admin.users.index.empty_restore') }}</td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $users->appends(request()->except('page'))->links() }}
    </div>
@endsection
