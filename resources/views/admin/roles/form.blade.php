@extends('admin.layouts.admin')

@php
    $isAdministrator = $role->name === 'administrator';
    $ticked = $isAdministrator ? array_keys(config('permissions.list')) : old('permissions', $role->permissions ?? []);
@endphp

@section('title', $role->exists ? $role->name : __('views.admin.roles.create'))

@section('page-header')
    <div class="page-header">
        <div class="page-header-row">
            <div>
                <h1 class="page-title">{{ $role->exists ? $role->name : __('views.admin.roles.create') }}</h1>
                <p class="page-subtitle">{{ $role->exists ? trans_choice('views.admin.roles.people', $members->count()) : __('views.admin.roles.create_intro') }}</p>
            </div>
            @if($role->exists && ! $isAdministrator)
                <form method="POST" action="{{ route('admin.roles.duplicate', $role) }}">
                    @csrf
                    <button class="btn btn-outline" type="submit">{{ __('views.admin.roles.duplicate') }}</button>
                </form>
            @endif
        </div>
    </div>
@endsection

@section('content')
    <div class="role-layout">
        <form class="stack" method="POST" action="{{ $role->exists ? route('admin.roles.update', $role) : route('admin.roles.store') }}">
            @csrf
            @if($role->exists) @method('PUT') @endif

            <section class="card" id="details">
                <div class="card-header"><h2 class="card-title">{{ __('views.admin.roles.details') }}</h2></div>
                <div class="card-body">
                    <div class="form-group">
                        <label class="form-label" for="name">{{ __('views.admin.roles.name') }}</label>
                        <input class="form-control @error('name') is-invalid @enderror" id="name" name="name" value="{{ old('name', $role->name) }}" maxlength="191" required
                               @if($role->exists && $role->isProtected()) readonly aria-describedby="name-note" @endif>
                        @if($role->exists && $role->isProtected())
                            <p class="form-hint" id="name-note">{{ __('views.admin.roles.protected_rename') }}</p>
                        @endif
                        @error('name')<p class="form-error">{{ $message }}</p>@enderror
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="description">{{ __('views.admin.roles.description') }}</label>
                        <input class="form-control" id="description" name="description" value="{{ old('description', $role->description) }}" maxlength="255" placeholder="{{ __('views.admin.roles.description_hint') }}">
                    </div>
                </div>
            </section>

            <section class="card" id="permissions">
                <div class="card-header"><h2 class="card-title">{{ __('views.admin.roles.permissions') }}</h2></div>
                <div class="card-body">
                    @if($isAdministrator)
                        <p class="role-note">{{ __('views.admin.roles.administrator_note') }}</p>
                    @else
                        <p class="muted">{{ __('views.admin.roles.permissions_intro') }}</p>
                    @endif

                    @foreach($groups as $group => $permissions)
                        <fieldset class="permission-group" @disabled($isAdministrator)>
                            <legend>{{ __("views.admin.permissions.{$group}") }}</legend>
                            @if($group === 'administration')
                                <p class="muted text-small">{{ __('views.admin.roles.administration_hint') }}</p>
                            @endif
                            @foreach($permissions as $permission)
                                <label class="permission-row @unless($permission['grantable']) is-locked @endunless">
                                    <input type="checkbox" name="permissions[]" value="{{ $permission['key'] }}"
                                           @checked(in_array($permission['key'], $ticked, true))
                                           @disabled(! $permission['grantable'])>
                                    <span class="permission-text">
                                        <strong>{{ $permission['label'] }}</strong>
                                        <code>{{ $permission['key'] }}</code>
                                        @if($permission['needs_plan'])
                                            <span class="chip chip-plan" title="{{ __('views.admin.roles.needs_plan_hint') }}">{{ __('views.admin.roles.needs_plan') }}</span>
                                        @endif
                                        @unless($permission['grantable'])
                                            <small class="muted">{{ __('views.admin.roles.not_yours') }}</small>
                                        @endunless
                                    </span>
                                </label>
                            @endforeach
                        </fieldset>
                    @endforeach
                </div>
                <div class="card-footer">
                    <div class="form-actions">
                        <button class="btn btn-primary" type="submit">{{ $role->exists ? __('views.admin.roles.save') : __('views.admin.roles.create') }}</button>
                        <a class="btn btn-ghost" href="{{ route('admin.roles.index') }}">{{ __('views.admin.users.edit.cancel') }}</a>
                    </div>
                </div>
            </section>
        </form>

        @if($role->exists)
            <div class="stack">
                <section class="card" id="members">
                    <div class="card-header"><h2 class="card-title">{{ __('views.admin.roles.members.title') }}</h2></div>
                    <div class="card-body">
                        @if($mayHandOut)
                            <form method="POST" action="{{ route('admin.roles.members.store', $role) }}" class="members-add">
                                @csrf
                                <label class="form-label" for="emails">{{ __('views.admin.roles.members.add') }}</label>
                                <textarea class="form-control @error('emails') is-invalid @enderror" id="emails" name="emails" rows="2" placeholder="{{ __('views.admin.roles.members.placeholder') }}" required>{{ old('emails') }}</textarea>
                                <p class="form-hint">{{ __('views.admin.roles.members.hint') }}</p>
                                @error('emails')<p class="form-error">{{ $message }}</p>@enderror
                                <button class="btn btn-primary btn-sm" type="submit">{{ __('views.admin.roles.members.submit') }}</button>
                            </form>
                        @else
                            <p class="muted">{{ __('views.admin.roles.members.not_yours') }}</p>
                        @endif

                        <ul class="item-list members-list">
                            @forelse($members as $member)
                                <li>
                                    <span class="item-main">
                                        <a href="{{ route('admin.users.show', $member) }}">{{ $member->name }}</a>
                                        <br><small class="muted">{{ $member->email }}</small>
                                    </span>
                                    @if(\App\Support\RoleAssignment::mayAssign($actor, $role, $member))
                                        <form method="POST" action="{{ route('admin.roles.members.destroy', [$role, $member]) }}"
                                              data-confirm-title="{{ __('views.admin.roles.members.remove') }}"
                                              data-confirm="{{ __('views.admin.roles.members.remove_body', ['name' => $member->name, 'role' => $role->name]) }}"
                                              data-confirm-action="{{ __('views.admin.roles.members.remove') }}">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-ghost btn-sm" type="submit" aria-label="{{ __('views.admin.roles.members.remove_named', ['name' => $member->name]) }}">{{ __('views.admin.roles.members.remove') }}</button>
                                        </form>
                                    @endif
                                </li>
                            @empty
                                <li class="muted">{{ __('views.admin.roles.members.none') }}</li>
                            @endforelse
                        </ul>
                    </div>
                </section>

                @unless($role->isProtected())
                    <section class="card card-danger" id="delete">
                        <div class="card-header"><h2 class="card-title">{{ __('views.admin.roles.delete') }}</h2></div>
                        <div class="card-body">
                            <p class="muted">{{ trans_choice('views.admin.roles.delete_hint', $members->count()) }}</p>
                            <form method="POST" action="{{ route('admin.roles.destroy', $role) }}" class="mt-3"
                                  data-confirm-title="{{ __('views.admin.roles.delete') }}"
                                  data-confirm="{{ __('views.admin.roles.delete_body', ['name' => $role->name, 'count' => $members->count()]) }}"
                                  data-confirm-action="{{ __('views.admin.roles.delete') }}">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-danger btn-sm" type="submit">{{ __('views.admin.roles.delete') }}</button>
                            </form>
                        </div>
                    </section>
                @endunless
            </div>
        @endif
    </div>
@endsection
