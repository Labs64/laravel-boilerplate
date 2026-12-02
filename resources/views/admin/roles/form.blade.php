@extends('admin.layouts.admin')

@php
    $isAdministrator = $role->name === 'administrator';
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
                <form method="POST" action="{{ route('admin.roles.duplicate', $role) }}" data-guard-unsaved>
                    @csrf
                    <button class="btn btn-outline" type="submit">{{ __('views.admin.roles.duplicate') }}</button>
                </form>
            @endif
        </div>
    </div>
@endsection

@section('content')
    <div class="role-layout">
        <form class="stack" method="POST" data-role-form action="{{ $role->exists ? route('admin.roles.update', $role) : route('admin.roles.store') }}">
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

            <section class="card" id="permissions" data-role-editor
                     data-count-template="{{ __('views.admin.roles.granted_of', ['granted' => ':granted', 'total' => ':total']) }}"
                     data-group-template="{{ __('views.admin.roles.of', ['granted' => ':granted', 'total' => ':total']) }}"
                     data-no-changes="{{ __('views.admin.roles.diff.none') }}"
                     data-added-template="{{ __('views.admin.roles.diff.added', ['count' => ':count']) }}"
                     data-removed-template="{{ __('views.admin.roles.diff.removed', ['count' => ':count']) }}"
                     data-sensitive-template="{{ __('views.admin.roles.diff.sensitive', ['count' => ':count']) }}"
                     data-confirm-template="{{ __('views.admin.roles.diff.confirm', ['permissions' => ':permissions']) }}"
                     data-confirm-title-text="{{ __('views.admin.roles.diff.confirm_title') }}"
                     data-confirm-action-text="{{ __('views.admin.roles.diff.confirm_action') }}"
                     data-unsaved-text="{{ __('views.admin.roles.diff.unsaved') }}"
                     data-unsaved-title="{{ __('views.admin.roles.diff.unsaved_title') }}"
                     data-unsaved-action="{{ __('views.admin.roles.diff.unsaved_action') }}">
                <div class="card-header perm-header">
                    <div>
                        <h2 class="card-title">{{ __('views.admin.roles.permissions') }}</h2>
                        <p class="muted text-small" data-granted-count aria-live="polite">{{ __('views.admin.roles.granted_of', ['granted' => $grantedCount, 'total' => $total]) }}</p>
                    </div>
                    @unless($isAdministrator)
                        <div class="perm-tools" data-js-only hidden>
                            <label class="perm-search">
                                <x-icon name="search" width="15" height="15" />
                                <span class="visually-hidden">{{ __('views.admin.roles.find_permission') }}</span>
                                <input class="form-control form-control-sm" type="search" placeholder="{{ __('views.admin.roles.find_permission') }}" data-perm-search autocomplete="off">
                            </label>
                            <label class="form-check perm-only">
                                <input type="checkbox" data-perm-only-granted> {{ __('views.admin.roles.only_granted') }}
                            </label>
                            <label class="form-check perm-only">
                                <input type="checkbox" data-perm-show-keys> {{ __('views.admin.roles.show_keys') }}
                            </label>
                            <button class="btn btn-ghost btn-sm" type="button" data-perm-toggle-all data-expand="{{ __('views.admin.roles.expand_all') }}" data-collapse="{{ __('views.admin.roles.collapse_all') }}">{{ __('views.admin.roles.collapse_all') }}</button>
                        </div>
                    @endunless
                </div>

                @if($isAdministrator)
                    <div class="card-body pb-0"><p class="role-note">{{ __('views.admin.roles.administrator_note') }}</p></div>
                @endif

                <div class="perm-groups">
                    @foreach($groups as $group)
                        @php $bodyId = 'perm-group-'.$group['key']; @endphp
                        <section class="perm-group @if($group['granted']) has-grants @endif" data-perm-group="{{ $group['key'] }}" @if(! $group['open']) data-collapsed @endif>
                            <div class="perm-group-head">
                                <button class="perm-group-toggle" type="button" aria-expanded="true" aria-controls="{{ $bodyId }}" data-perm-group-toggle>
                                    <x-icon name="chevron" width="16" height="16" class="icon perm-chevron" />
                                    <span class="perm-group-name">{{ $group['label'] }}</span>
                                    <span class="perm-group-count" data-group-count>{{ __('views.admin.roles.of', ['granted' => $group['granted'], 'total' => count($group['permissions'])]) }}</span>
                                    <span class="perm-group-state" data-level-custom @if($group['level'] !== 'custom') hidden @endif>{{ __('permissions.levels.custom') }}</span>
                                    @if($group['needs_plan'])<span class="chip chip-plan">{{ __('views.admin.roles.needs_plan') }}</span>@endif
                                    @if($group['sensitive'])<span class="chip chip-sensitive"><x-icon name="alert" width="12" height="12" /> {{ __('views.admin.permissions.sensitive') }}</span>@endif
                                </button>
                                @unless($isAdministrator)
                                    <div class="level-picker" role="group" aria-label="{{ __('views.admin.roles.level_for', ['group' => $group['label']]) }}" data-js-only hidden>
                                        {{-- The same four places in every group; a level the group lacks is disabled. --}}
                                        @foreach(['none', ...\App\Support\Permissions::LEVELS] as $level)
                                            <button type="button" class="level" data-level="{{ $level }}" aria-pressed="{{ $group['level'] === $level ? 'true' : 'false' }}"
                                                    @disabled($level !== 'none' && ! in_array($level, $group['levels'], true))>{{ __('permissions.levels.'.$level) }}</button>
                                        @endforeach
                                    </div>
                                @endunless
                            </div>
                            <div class="perm-group-body" id="{{ $bodyId }}">
                                @if($group['needs_plan'])
                                    <p class="perm-group-note">{{ __('views.admin.roles.needs_plan_hint') }}</p>
                                @endif
                                @foreach($group['permissions'] as $permission)
                                    <label class="permission-row @unless($permission['grantable']) is-locked @endunless"
                                           data-perm-row data-search="{{ Str::lower($permission['label'].' '.$permission['key'].' '.$group['label']) }}">
                                        <input type="checkbox" name="permissions[]" value="{{ $permission['key'] }}"
                                               data-level="{{ $permission['level'] }}" data-label="{{ $permission['label'] }}"
                                               @if($permission['sensitive']) data-sensitive @endif
                                               @checked($permission['granted'])
                                               @disabled($isAdministrator || ! $permission['grantable'])>
                                        <span class="permission-text">
                                            <span class="permission-title">
                                                <strong>{{ $permission['label'] }}</strong>
                                                <span class="level-tag">{{ __('permissions.levels.'.$permission['level']) }}</span>
                                                @if($permission['area'])<span class="chip">{{ __('views.admin.permissions.area') }}</span>@endif
                                                @if($permission['sensitive'])<x-icon name="alert" width="14" height="14" class="icon sensitive-mark" /><span class="visually-hidden">{{ __('views.admin.permissions.sensitive') }}</span>@endif
                                            </span>
                                            <code>{{ $permission['key'] }}</code>
                                            @unless($permission['grantable'] || $isAdministrator)
                                                <small class="muted">{{ __('views.admin.roles.not_yours') }}</small>
                                            @endunless
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        </section>
                    @endforeach
                    <p class="card-body muted" data-perm-none hidden>{{ __('views.admin.roles.no_permission_matches') }}</p>
                </div>

                <div class="save-bar">
                    <div class="save-diff" aria-live="polite">
                        <span data-diff-summary>{{ __('views.admin.roles.diff.none') }}</span>
                        <ul class="save-diff-list" data-diff-list hidden></ul>
                    </div>
                    <div class="form-actions">
                        <button class="btn btn-ghost" type="button" data-diff-reset hidden>{{ __('views.admin.roles.diff.reset') }}</button>
                        <a class="btn btn-ghost" href="{{ route('admin.roles.index') }}">{{ __('views.admin.users.edit.cancel') }}</a>
                        <button class="btn btn-primary" type="submit">{{ $role->exists ? __('views.admin.roles.save') : __('views.admin.roles.create') }}</button>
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
                            <form method="POST" action="{{ route('admin.roles.members.store', $role) }}" class="members-add" data-guard-unsaved>
                                @csrf
                                <label class="form-label" for="emails">{{ __('views.admin.roles.members.add') }}</label>
                                <textarea class="form-control @error('emails') is-invalid @enderror" id="emails" name="emails" rows="2" placeholder="{{ __('views.admin.roles.members.placeholder') }}" required>{{ old('emails') }}</textarea>
                                <p class="form-hint">{{ __('views.admin.roles.members.hint') }}</p>
                                @error('emails')<p class="form-error">{{ $message }}</p>@enderror
                                <button class="btn btn-outline btn-sm" type="submit">{{ __('views.admin.roles.members.submit') }}</button>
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
