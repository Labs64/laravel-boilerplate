@extends('admin.layouts.admin')

@section('title', $answer ? $answer['label'] : __('views.admin.permissions.title'))

@include('admin.permissions._tabs')

@section('content')
    <div class="who-layout">
        <nav class="card who-index" aria-label="{{ __('views.admin.permissions.who.pick') }}" data-filter-list>
            <div class="who-index-search">
                <label class="visually-hidden" for="who-filter">{{ __('views.admin.permissions.who.filter') }}</label>
                <input class="form-control" type="search" id="who-filter" placeholder="{{ __('views.admin.permissions.who.filter') }}" data-filter-input autocomplete="off">
            </div>
            <div class="who-index-list">
                @foreach($groups as $group)
                    <section class="who-index-group" data-filter-group>
                        <h2>{{ $group['label'] }}</h2>
                        <ul>
                            @foreach($group['permissions'] as $permission)
                                <li data-filter-item="{{ Str::lower($permission['label'].' '.$permission['key'].' '.$group['label']) }}">
                                    <a href="{{ route('admin.permissions', ['permission' => $permission['key']]) }}"
                                       @if($answer && $answer['key'] === $permission['key']) aria-current="true" @endif>
                                        <span class="who-index-label">
                                            {{ $permission['label'] }}
                                            @if($permission['sensitive'])
                                                <x-icon name="alert" width="14" height="14" class="icon sensitive-mark" />
                                                <span class="visually-hidden">{{ __('views.admin.permissions.sensitive') }}</span>
                                            @endif
                                        </span>
                                        <span class="who-index-count" title="{{ trans_choice('views.admin.permissions.who.role_count', $counts[$permission['key']] ?? 0) }}">{{ $counts[$permission['key']] ?? 0 }}</span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endforeach
                <p class="muted text-small who-index-none" data-filter-empty hidden>{{ __('views.admin.permissions.who.no_match') }}</p>
            </div>
        </nav>

        <div class="who-answer">
            @if($answer)
                <section class="card">
                    <div class="card-body who-head">
                        <div class="chips">
                            @if($answer['area'])<span class="chip">{{ __('views.admin.permissions.area') }}</span>@endif
                            @if($answer['sensitive'])<span class="chip chip-sensitive"><x-icon name="alert" width="13" height="13" /> {{ __('views.admin.permissions.sensitive') }}</span>@endif
                            @if($answer['module'])<span class="chip chip-plan">{{ __('views.admin.roles.needs_plan') }}</span>@endif
                        </div>
                        <h2 class="who-title">{{ $answer['label'] }}</h2>
                        <code class="muted">{{ $answer['key'] }}</code>
                        <p class="who-sentence">
                            {{ trans_choice('views.admin.permissions.who.sentence', $answer['roles']->count(), ['people' => trans_choice('views.admin.permissions.who.people', $answer['count'])]) }}
                            {{ trans_choice('views.admin.permissions.who.administrators', $administrators) }}
                        </p>
                        @if($answer['module'])
                            <p class="who-plan">{{ __('views.admin.permissions.who.plan', ['valid' => $answer['valid'], 'count' => $answer['count']]) }}</p>
                        @endif
                    </div>
                </section>

                <section class="card mt-4">
                    <div class="card-header"><h2 class="card-title">{{ __('views.admin.permissions.who.roles') }}</h2></div>
                    <ul class="item-list who-roles">
                        @forelse($answer['roles'] as $role)
                            <li>
                                <span class="item-main">
                                    <a href="{{ route('admin.roles.edit', $role) }}">{{ $role->name }}</a>
                                    @if($role->description)<br><small class="muted">{{ $role->description }}</small>@endif
                                </span>
                                <span class="num muted">{{ trans_choice('views.admin.roles.people', $role->users_count) }}</span>
                            </li>
                        @empty
                            <li class="muted">{{ __('views.admin.permissions.who.no_roles') }}</li>
                        @endforelse
                    </ul>
                </section>

                <section class="card mt-4">
                    <div class="card-header"><h2 class="card-title">{{ __('views.admin.permissions.who.people_title') }}</h2></div>
                    <div class="table-responsive" tabindex="0">
                        <table class="table">
                            <thead>
                            <tr>
                                <th>{{ __('views.admin.permissions.who.person') }}</th>
                                <th>{{ __('views.admin.permissions.who.through') }}</th>
                            </tr>
                            </thead>
                            <tbody>
                            @forelse($answer['people'] as $person)
                                <tr>
                                    <td class="wrap"><a href="{{ route('admin.users.show', $person) }}#access">{{ $person->name }}</a><br><small class="muted">{{ $person->email }}</small></td>
                                    <td class="wrap">{{ $person->roles->pluck('name')->intersect($answer['roles']->pluck('name'))->implode(', ') }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="2" class="muted">{{ __('views.admin.permissions.who.nobody') }}</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if($answer['count'] > $answer['people']->count())
                        <div class="card-footer muted text-small">{{ __('views.admin.permissions.who.more', ['count' => $answer['count'] - $answer['people']->count()]) }}</div>
                    @endif
                </section>
            @else
                <section class="card who-empty">
                    <div class="card-body">
                        <h2 class="who-title">{{ __('views.admin.permissions.who.start_title') }}</h2>
                        <p class="muted">{{ __('views.admin.permissions.who.start_body') }}</p>
                        @if($sensitive)
                            <h3 class="who-subtitle">{{ __('views.admin.permissions.who.start_sensitive') }}</h3>
                            <ul class="who-shortcuts">
                                @foreach($sensitive as $key)
                                    <li>
                                        <a href="{{ route('admin.permissions', ['permission' => $key]) }}">
                                            <x-icon name="alert" width="15" height="15" class="icon sensitive-mark" />
                                            {{ __(config('permissions.list')[$key]) }}
                                            <span class="muted">{{ trans_choice('views.admin.permissions.who.role_count', $counts[$key] ?? 0) }}</span>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                </section>
            @endif
        </div>
    </div>

    <x-tour name="permissions" :steps="[
        ['element' => '.overview-tabs', 'title' => __('views.tour.permissions.tabs.title'), 'description' => __('views.tour.permissions.tabs.description')],
        ['element' => '.who-index', 'title' => __('views.tour.permissions.pick.title'), 'description' => __('views.tour.permissions.pick.description')],
        ['element' => '.page-header .btn-outline', 'title' => __('views.tour.permissions.export.title'), 'description' => __('views.tour.permissions.export.description')],
    ]" />
@endsection
