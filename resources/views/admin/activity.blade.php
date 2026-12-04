@extends('admin.layouts.admin')

@section('title', __('views.admin.activity.title'))

@section('content')
    <div class="card">
        <div class="card-header table-tools">
            <form method="GET" class="list-search" role="search">
                <select class="form-control form-control-inline" name="log" aria-label="{{ __('views.admin.activity.area') }}">
                    <option value="">{{ __('views.admin.activity.all_areas') }}</option>
                    @foreach($logs as $name)
                        <option value="{{ $name }}" @selected($log === $name)>{{ __("views.admin.activity.areas.{$name}") }}</option>
                    @endforeach
                </select>
                <input class="form-control" type="search" name="q" value="{{ $search }}" placeholder="{{ __('views.admin.activity.search') }}" aria-label="{{ __('views.admin.activity.search') }}">
                <button type="submit" class="btn btn-outline">{{ __('views.table.search') }}</button>
            </form>
        </div>
        <div class="table-responsive" tabindex="0">
            <table class="table">
                <thead>
                <tr>
                    <th>{{ __('views.admin.activity.when') }}</th>
                    <th>{{ __('views.admin.activity.who') }}</th>
                    <th>{{ __('views.admin.activity.what') }}</th>
                    <th>{{ __('views.admin.activity.about') }}</th>
                    <th>{{ __('views.admin.activity.details') }}</th>
                </tr>
                </thead>
                <tbody>
                @forelse($activities as $activity)
                    @php
                        $properties = $activity->properties;
                        $shown = fn ($value) => is_array($value) ? (implode(', ', $value) ?: '–') : ($value === null ? '–' : (string) $value);
                        $details = collect($properties['changes'] ?? [])
                            ->map(fn ($change, $field) => $field.': '.$shown($change['old'] ?? null).' → '.$shown($change['new'] ?? null))
                            ->values()
                            ->when($properties['password_changed'] ?? false, fn ($list) => $list->push(__('views.admin.activity.password_changed')))
                            ->when($properties['roles_added'] ?? false, fn ($list) => $list->push(__('views.admin.activity.roles_added', ['roles' => implode(', ', $properties['roles_added'])])))
                            ->when($properties['roles_removed'] ?? false, fn ($list) => $list->push(__('views.admin.activity.roles_removed', ['roles' => implode(', ', $properties['roles_removed'])])));
                    @endphp
                    <tr>
                        <td class="cell-date"><time datetime="{{ $activity->created_at?->toIso8601String() }}" title="{{ $activity->created_at?->isoFormat('LLL') }}">{{ $activity->created_at?->diffForHumans() }}</time></td>
                        <td>{{ $activity->causer?->name ?? $properties['causer_label'] ?? __('views.admin.activity.system') }}</td>
                        <td>{{ __('views.admin.activity.events.'.$activity->description) }}</td>
                        <td>{{ $properties['subject_label'] ?? '' }}</td>
                        <td class="wrap">{{ $details->implode('; ') }}</td>
                    </tr>
                @empty
                    <tr class="empty-row"><td colspan="5">{{ __('views.admin.activity.empty') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $activities->links() }}
        <div class="card-note">
            <span>{{ __('views.admin.activity.retention', ['days' => config('activitylog.clean_after_days')]) }}</span>
        </div>
    </div>
@endsection
