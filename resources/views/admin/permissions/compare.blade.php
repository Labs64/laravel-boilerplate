@extends('admin.layouts.admin')

@section('title', __('views.admin.permissions.tabs.compare'))

@include('admin.permissions._tabs')

@section('content')
    <form method="GET" class="card compare-controls" data-auto-submit>
        <div class="card-body compare-controls-body">
            <div class="form-group">
                <label class="form-label" for="group">{{ __('views.admin.permissions.compare.group') }}</label>
                <select class="form-control" id="group" name="group">
                    <option value="all" @selected($group === 'all')>{{ __('views.admin.permissions.compare.all_groups') }}</option>
                    @foreach($groups as $item)
                        <option value="{{ $item['key'] }}" @selected($group === $item['key'])>{{ $item['label'] }}</option>
                    @endforeach
                </select>
            </div>

            <div class="compare-roles">
                <span class="form-label">{{ __('views.admin.permissions.compare.roles') }} <span class="muted text-small">{{ __('views.admin.permissions.compare.roles_hint') }}</span></span>
                <ul class="role-tokens">
                    @foreach($selected as $role)
                        <li class="role-token">
                            <input type="hidden" name="roles[]" value="{{ $role->id }}">
                            <span>{{ $role->name }}</span>
                            <a href="{{ route('admin.permissions.compare', array_filter(['roles' => $selected->pluck('id')->reject(fn ($id) => $id === $role->id)->values()->all() ?: [0], 'group' => $group, 'differences' => $differences ? 1 : null])) }}"
                               aria-label="{{ __('views.admin.permissions.compare.remove', ['name' => $role->name]) }}">×</a>
                        </li>
                    @endforeach
                </ul>
                @if($selected->count() < 6)
                    <details class="role-adder" data-filter-list>
                        <summary class="btn btn-outline btn-sm">{{ __('views.admin.permissions.compare.add') }}</summary>
                        <div class="role-adder-panel">
                            <input class="form-control form-control-sm" type="search" placeholder="{{ __('views.admin.permissions.compare.find_role') }}" aria-label="{{ __('views.admin.permissions.compare.find_role') }}" data-filter-input autocomplete="off">
                            <ul class="role-adder-list">
                                @foreach($roles->whereNotIn('id', $selected->pluck('id')) as $role)
                                    <li data-filter-item="{{ Str::lower($role->name.' '.$role->description) }}">
                                        <label class="compare-role">
                                            <input type="checkbox" name="roles[]" value="{{ $role->id }}">
                                            <span>{{ $role->name }}</span>
                                            <small class="muted">{{ trans_choice('views.admin.roles.people', $role->users_count) }}</small>
                                        </label>
                                    </li>
                                @endforeach
                                <li class="muted text-small" data-filter-empty hidden>{{ __('views.admin.roles.none_found') }}</li>
                            </ul>
                        </div>
                    </details>
                @endif
            </div>

            <div class="compare-actions">
                <label class="form-check">
                    <input type="checkbox" name="differences" value="1" @checked($differences)>
                    {{ __('views.admin.permissions.compare.only_differences') }}
                </label>
                <button class="btn btn-primary btn-sm" type="submit" data-hide-when-auto>{{ __('views.admin.permissions.compare.submit') }}</button>
            </div>
        </div>
    </form>

    <section class="card mt-4">
        @if($selected->isEmpty())
            <div class="card-body muted">{{ __('views.admin.permissions.compare.pick_roles') }}</div>
        @else
            <div class="table-responsive compare-scroll">
                <table class="table compare-table">
                    <thead>
                    <tr>
                        <th scope="col" class="compare-sticky">{{ __('views.admin.permissions.permission') }}</th>
                        @foreach($selected as $role)
                            <th scope="col" class="compare-role-head">
                                <a href="{{ route('admin.roles.edit', $role) }}">{{ $role->name }}</a>
                                <small class="muted">{{ trans_choice('views.admin.roles.people', $role->users_count) }}</small>
                            </th>
                        @endforeach
                    </tr>
                    </thead>
                    <tbody>
                    @php $lastGroup = null; @endphp
                    @forelse($rows as $row)
                        @if($group === 'all' && $row['group'] !== $lastGroup)
                            <tr class="compare-group"><th colspan="{{ $selected->count() + 1 }}" scope="rowgroup">{{ $row['group'] }}</th></tr>
                            @php $lastGroup = $row['group']; @endphp
                        @endif
                        <tr data-permission="{{ $row['permission']['key'] }}" @if($row['differs']) data-differs="{{ $row['permission']['key'] }}" class="is-different" @endif>
                            <th scope="row" class="compare-sticky wrap">
                                <span class="compare-label">{{ $row['permission']['label'] }}</span>
                                @if($row['permission']['sensitive'])<x-icon name="alert" width="13" height="13" class="icon sensitive-mark" /><span class="visually-hidden">{{ __('views.admin.permissions.sensitive') }}</span>@endif
                                @if($row['differs'])<span class="chip chip-differs">{{ __('views.admin.permissions.compare.differs') }}</span>@endif
                                <br><code class="muted">{{ $row['permission']['key'] }}</code>
                            </th>
                            @foreach($row['cells'] as $granted)
                                <td class="compare-cell">
                                    @if($granted)
                                        <span class="grant-yes"><x-icon name="check" width="18" height="18" /><span class="visually-hidden">{{ __('views.admin.permissions.compare.granted') }}</span></span>
                                    @else
                                        <span class="grant-no" aria-label="{{ __('views.admin.permissions.compare.not_granted') }}">–</span>
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @empty
                        <tr><td colspan="{{ $selected->count() + 1 }}" class="muted">{{ __('views.admin.permissions.compare.same') }}</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
