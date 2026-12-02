@extends('admin.layouts.admin')

@section('title', __('views.admin.permissions.title'))

@section('content')
    <form method="POST" action="{{ route('admin.permissions.update') }}" class="card">
        @csrf
        @method('PUT')
        <div class="card-header">
            <p class="card-note p-0">{{ __('views.admin.permissions.intro') }}</p>
        </div>
        <div class="table-responsive">
            <table class="table">
                <thead>
                <tr>
                    <th>{{ __('views.admin.permissions.permission') }}</th>
                    @foreach($roles as $role)
                        <th><a href="{{ route('admin.roles.edit', $role) }}">{{ $role->name }}</a></th>
                    @endforeach
                </tr>
                </thead>
                @foreach([
                    __('views.admin.permissions.areas') => array_intersect_key($permissions, array_flip($areas)),
                    __('views.admin.permissions.administration') => array_diff_key($permissions, array_flip($areas)),
                ] as $section => $sectionPermissions)
                <tbody>
                <tr>
                    <th colspan="{{ $roles->count() + 1 }}" scope="rowgroup">
                        {{ $section }}
                    </th>
                </tr>
                @foreach($sectionPermissions as $permission => $label)
                    <tr>
                        <td class="wrap">
                            <strong>{{ __($label) }}</strong>
                            @if((config('permissions.entitlements')[$permission] ?? null))
                                <span class="chip chip-plan" title="{{ __('views.admin.roles.needs_plan_hint') }}">{{ __('views.admin.roles.needs_plan') }}</span>
                            @endif
                            <br>
                            <small class="text-muted">{{ $permission }}</small>
                        </td>
                        @foreach($roles as $role)
                            <td>
                                @if($role->name === 'administrator')
                                    <input type="checkbox" checked disabled aria-label="{{ $role->name }}: {{ __($label) }}">
                                @else
                                    <input type="checkbox" name="permissions[{{ $role->id }}][]" value="{{ $permission }}"
                                           @checked(in_array($permission, $role->permissions ?? [], true))
                                           @disabled(! in_array($permission, $grantable, true))
                                           aria-label="{{ $role->name }}: {{ __($label) }}">
                                @endif
                            </td>
                        @endforeach
                    </tr>
                @endforeach
                </tbody>
                @endforeach
            </table>
        </div>
        <div class="card-footer">
            <div class="form-actions">
                <button class="btn btn-primary" type="submit">{{ __('views.admin.permissions.save') }}</button>
            </div>
        </div>
    </form>
@endsection
