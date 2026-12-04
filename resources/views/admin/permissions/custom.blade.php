@extends('admin.layouts.admin')

@section('title', __('views.admin.permissions.tabs.custom'))

@include('admin.permissions._tabs')

@section('content')
    <div class="row col-8-4">
        <section class="card" id="custom-permissions">
            <div class="card-header"><h2 class="card-title">{{ __('views.admin.permissions.custom.list') }}</h2></div>
            @if($custom->isEmpty())
                <div class="card-body"><p class="muted">{{ __('views.admin.permissions.custom.none') }}</p></div>
            @else
                <div class="table-responsive" tabindex="0">
                    <table class="table">
                        <thead>
                        <tr>
                            <th>{{ __('views.admin.permissions.permission') }}</th>
                            <th>{{ __('views.admin.permissions.custom.group') }}</th>
                            <th><span class="visually-hidden">{{ __('views.admin.users.index.actions') }}</span></th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach($custom as $permission)
                            <tr>
                                <td>
                                    <span class="cell-person">
                                        <a href="{{ route('admin.permissions', ['permission' => $permission->key]) }}">{{ $permission->label }}</a>
                                        <code class="muted">{{ $permission->key }}</code>
                                    </span>
                                    <span class="chips chips-inline mt-2">
                                        @if($permission->area)<span class="chip chip-strong">{{ __('views.admin.permissions.area') }}</span>@endif
                                        @if($permission->sensitive)<span class="chip chip-sensitive">{{ __('views.admin.permissions.sensitive') }}</span>@endif
                                    </span>
                                </td>
                                <td>
                                    {{ $permission->group ? ($groups[$permission->group] ?? $permission->group) : __('permissions.groups.other') }}
                                    <br><small class="muted">{{ __("permissions.levels.{$permission->level}") }}</small>
                                </td>
                                <td>
                                    <div class="row-actions">
                                        <form method="POST" action="{{ route('admin.permissions.custom.destroy', $permission) }}"
                                              data-confirm-title="{{ __('views.admin.permissions.custom.delete_title') }}"
                                              data-confirm="{{ __('views.admin.permissions.custom.delete_body', ['key' => $permission->key]) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-outline btn-sm text-red" aria-label="{{ __('views.admin.users.index.delete') }} {{ $permission->key }}" title="{{ __('views.admin.users.index.delete') }}">
                                                <x-icon name="trash" />
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
            <div class="card-note">
                <span>{{ __('views.admin.permissions.custom.code') }} <code>->middleware('can:reports.view')</code> · <code>@@can('reports.view')</code> · <code>$user->hasPermission('reports.view')</code></span>
            </div>
        </section>

        <section class="card" id="custom-permission-form">
            <div class="card-header"><h2 class="card-title">{{ __('views.admin.permissions.custom.add') }}</h2></div>
            <div class="card-body">
                <p class="muted mb-3">{{ __('views.admin.permissions.custom.intro') }}</p>
                <form method="POST" action="{{ route('admin.permissions.custom.store') }}">
                    @csrf
                    <x-field name="label" :label="__('views.admin.permissions.custom.label')" :help="__('views.admin.permissions.custom.label_help')" required maxlength="255" />
                    <x-field name="key" :label="__('views.admin.permissions.custom.key')" :help="__('views.admin.permissions.custom.key_help')" required maxlength="100" pattern="[a-z][a-z0-9_\-]*(\.[a-z][a-z0-9_\-]*)+" spellcheck="false" autocomplete="off" />
                    <div class="form-group">
                        <label class="form-label" for="group">{{ __('views.admin.permissions.custom.group') }}</label>
                        <select class="form-control" id="group" name="group">
                            <option value="">{{ __('permissions.groups.other') }}</option>
                            @foreach($groups as $key => $label)
                                <option value="{{ $key }}" @selected(old('group') === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="level">{{ __('views.admin.permissions.custom.level') }}</label>
                        <select class="form-control" id="level" name="level" aria-describedby="level-help">
                            @foreach($levels as $level)
                                <option value="{{ $level }}" @selected(old('level', 'view') === $level)>{{ __("permissions.levels.{$level}") }}</option>
                            @endforeach
                        </select>
                        <div class="form-help" id="level-help">{{ __('views.admin.permissions.custom.level_help') }}</div>
                    </div>
                    <div class="form-group">
                        <input type="hidden" name="area" value="0">
                        <label class="form-check"><input type="checkbox" name="area" value="1" @checked(old('area'))> {{ __('views.admin.permissions.custom.area') }}</label>
                        <input type="hidden" name="sensitive" value="0">
                        <label class="form-check"><input type="checkbox" name="sensitive" value="1" @checked(old('sensitive'))> {{ __('views.admin.permissions.custom.sensitive') }}</label>
                    </div>
                    <button class="btn btn-primary" type="submit">{{ __('views.admin.permissions.custom.submit') }}</button>
                </form>
            </div>
        </section>
    </div>
@endsection
