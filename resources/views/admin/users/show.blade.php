@extends('admin.layouts.admin')

@section('title', __('views.admin.users.show.title', ['name' => $user->name]))

@section('content')
    <div class="card">
        <div class="table-responsive">
            <table class="table details-table">
                <tbody>
                <tr>
                    <th scope="row">{{ __('views.admin.users.show.table_header_0') }}</th>
                    <td><img class="avatar-img" src="{{ $user->avatar }}" alt="" width="64" height="64"></td>
                </tr>
                <tr>
                    <th scope="row">{{ __('views.admin.users.show.table_header_1') }}</th>
                    <td class="wrap">{{ $user->name }}</td>
                </tr>
                <tr>
                    <th scope="row">{{ __('views.admin.users.show.table_header_2') }}</th>
                    <td><a href="mailto:{{ $user->email }}">{{ $user->email }}</a></td>
                </tr>
                <tr>
                    <th scope="row">{{ __('views.admin.users.show.table_header_3') }}</th>
                    <td>{{ $user->roles->pluck('name')->implode(', ') }}</td>
                </tr>
                <tr>
                    <th scope="row">{{ __('views.admin.users.show.table_header_4') }}</th>
                    <td><x-status :on="$user->active" :yes="__('views.admin.users.show.active')" :no="__('views.admin.users.show.inactive')" /></td>
                </tr>
                <tr>
                    <th scope="row">{{ __('views.admin.users.show.table_header_5') }}</th>
                    <td><x-status :on="$user->confirmed" :yes="__('views.admin.users.show.confirmed')" :no="__('views.admin.users.show.not_confirmed')" off="yellow" /></td>
                </tr>
                @foreach(['table_header_6' => $user->created_at, 'table_header_7' => $user->updated_at, 'table_header_8' => $user->last_login] as $label => $date)
                    <tr>
                        <th scope="row">{{ __("views.admin.users.show.{$label}") }}</th>
                        <td class="wrap">{{ $date ? "{$date} ({$date->diffForHumans()})" : __('views.admin.users.show.never') }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection
