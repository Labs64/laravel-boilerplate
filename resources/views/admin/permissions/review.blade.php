@extends('admin.layouts.admin')

@section('title', __('views.admin.permissions.tabs.review'))

@include('admin.permissions._tabs')

@php
    $checks = [
        'sensitive' => count($sensitive),
        'alike' => count($alike),
        'unused' => $unused->count(),
        'empty' => $empty->count(),
        'ungranted' => count($ungranted),
        'changes' => $changes->count(),
    ];
@endphp

@section('content')
    <div class="review-layout">
        <aside class="review-summary">
            <div class="card">
                <div class="card-body">
                    <h2 class="card-title">{{ __('views.admin.permissions.review.summary') }}</h2>
                    <p class="muted text-small mt-2">
                        @if($last)
                            {{ __('views.admin.permissions.review.reviewed_by', ['name' => data_get($last->properties, 'causer_label') ?? '–', 'when' => $last->created_at->diffForHumans()]) }}
                        @else
                            {{ __('views.admin.permissions.review.never') }}
                        @endif
                    </p>
                    <ul class="review-checklist">
                        @foreach($checks as $check => $count)
                            <li>
                                <a href="#review-{{ $check }}">
                                    <span class="review-dot {{ $count === 0 ? 'is-clear' : ($check === 'sensitive' || $check === 'changes' ? 'is-look' : 'is-attention') }}" aria-hidden="true"></span>
                                    <span>{{ __("views.admin.permissions.review.{$check}.title") }}</span>
                                    <span class="num">{{ $count }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                    <form method="POST" action="{{ route('admin.permissions.reviewed') }}" class="mt-4">
                        @csrf
                        <button class="btn btn-primary btn-block" type="submit"><x-icon name="check" width="16" height="16" /> {{ __('views.admin.permissions.review.mark') }}</button>
                    </form>
                    <p class="muted text-small mt-2">{{ __('views.admin.permissions.review.mark_hint') }}</p>
                </div>
            </div>
        </aside>

        <div class="stack">
            <section class="card" id="review-sensitive">
                <div class="card-header">
                    <h2 class="card-title">{{ __('views.admin.permissions.review.sensitive.title') }}</h2>
                </div>
                <div class="card-body pb-0">
                    <p class="muted">{{ __('views.admin.permissions.review.sensitive.intro') }} {{ trans_choice('views.admin.permissions.who.administrators', $administrators) }}</p>
                </div>
                @if($sensitive)
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                            <tr>
                                <th>{{ __('views.admin.permissions.who.person') }}</th>
                                <th>{{ __('views.admin.permissions.review.sensitive.what') }}</th>
                                <th>{{ __('views.admin.permissions.who.through') }}</th>
                            </tr>
                            </thead>
                            <tbody>
                            @foreach($sensitive as $holder)
                                <tr data-finding="sensitive" data-user="{{ $holder['user']->email }}">
                                    <td class="wrap"><a href="{{ route('admin.users.show', $holder['user']) }}#access">{{ $holder['user']->name }}</a><br><small class="muted">{{ $holder['user']->email }}</small></td>
                                    <td class="wrap"><div class="chips mt-0">@foreach($holder['permissions'] as $key)<span class="chip chip-sensitive">{{ __(config('permissions.list')[$key]) }}</span>@endforeach</div></td>
                                    <td class="wrap">{{ implode(', ', $holder['roles']) }}</td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="card-body"><p class="review-clear"><x-icon name="check" width="16" height="16" /> {{ __('views.admin.permissions.review.sensitive.none') }}</p></div>
                @endif
            </section>

            <section class="card" id="review-alike">
                <div class="card-header"><h2 class="card-title">{{ __('views.admin.permissions.review.alike.title') }}</h2></div>
                <div class="card-body">
                    <p class="muted">{{ __('views.admin.permissions.review.alike.intro') }}</p>
                    @forelse($alike as $pair)
                        @if($loop->index === 6)
                            <details class="review-more"><summary>{{ __('views.admin.permissions.review.show_more', ['count' => count($alike) - 6]) }}</summary>
                        @endif
                        <div class="review-item" data-finding="alike" data-roles="{{ $pair[0]->name }},{{ $pair[1]->name }}">
                            <div>
                                <strong>{{ $pair[0]->name }}</strong> <span class="muted">&amp;</span> <strong>{{ $pair[1]->name }}</strong>
                                <br><small class="muted">
                                    @if($pair['only'] === [])
                                        {{ __('views.admin.permissions.review.alike.same') }}
                                    @else
                                        {{ __('views.admin.permissions.review.alike.only', ['permission' => __(config('permissions.list')[$pair['only'][0]])]) }}
                                    @endif
                                </small>
                            </div>
                            <a class="btn btn-outline btn-sm" href="{{ route('admin.permissions.compare', ['roles' => [$pair[0]->id, $pair[1]->id]]) }}"><x-icon name="compare" width="15" height="15" /> {{ __('views.admin.permissions.review.alike.compare') }}</a>
                        </div>
                        @if($loop->last && $loop->count > 6)
                            </details>
                        @endif
                    @empty
                        <p class="review-clear"><x-icon name="check" width="16" height="16" /> {{ __('views.admin.permissions.review.alike.none') }}</p>
                    @endforelse
                </div>
            </section>

            <div class="review-pair">
                <section class="card" id="review-unused">
                    <div class="card-header"><h2 class="card-title">{{ __('views.admin.permissions.review.unused.title') }}</h2></div>
                    <div class="card-body">
                        <p class="muted">{{ __('views.admin.permissions.review.unused.intro') }}</p>
                        @forelse($unused as $role)
                            <div class="review-item" data-finding="unused" data-role="{{ $role->name }}">
                                <a href="{{ route('admin.roles.edit', $role) }}">{{ $role->name }}</a>
                                <a class="btn btn-ghost btn-sm" href="{{ route('admin.roles.edit', $role) }}#delete">{{ __('views.admin.roles.open') }}</a>
                            </div>
                        @empty
                            <p class="review-clear"><x-icon name="check" width="16" height="16" /> {{ __('views.admin.permissions.review.unused.none') }}</p>
                        @endforelse
                    </div>
                </section>

                <section class="card" id="review-empty">
                    <div class="card-header"><h2 class="card-title">{{ __('views.admin.permissions.review.empty.title') }}</h2></div>
                    <div class="card-body">
                        <p class="muted">{{ __('views.admin.permissions.review.empty.intro') }}</p>
                        @forelse($empty as $role)
                            <div class="review-item" data-finding="empty" data-role="{{ $role->name }}">
                                <span><a href="{{ route('admin.roles.edit', $role) }}">{{ $role->name }}</a> <small class="muted">{{ trans_choice('views.admin.roles.people', $role->users_count) }}</small></span>
                                <a class="btn btn-ghost btn-sm" href="{{ route('admin.roles.edit', $role) }}#permissions">{{ __('views.admin.roles.open') }}</a>
                            </div>
                        @empty
                            <p class="review-clear"><x-icon name="check" width="16" height="16" /> {{ __('views.admin.permissions.review.empty.none') }}</p>
                        @endforelse
                    </div>
                </section>
            </div>

            <section class="card" id="review-ungranted">
                <div class="card-header"><h2 class="card-title">{{ __('views.admin.permissions.review.ungranted.title') }}</h2></div>
                <div class="card-body">
                    <p class="muted">{{ __('views.admin.permissions.review.ungranted.intro') }}</p>
                    @if($ungranted)
                        <div class="chips">
                            @foreach($ungranted as $key)
                                <a class="chip" href="{{ route('admin.permissions', ['permission' => $key]) }}" data-finding="ungranted" data-permission="{{ $key }}">{{ __(config('permissions.list')[$key]) }}</a>
                            @endforeach
                        </div>
                    @else
                        <p class="review-clear"><x-icon name="check" width="16" height="16" /> {{ __('views.admin.permissions.review.ungranted.none') }}</p>
                    @endif

                    @if($plans->isNotEmpty())
                        <h3 class="review-subtitle">{{ __('views.admin.permissions.review.plans.title') }}</h3>
                        @foreach($plans as $plan)
                            @php $share = $plan['count'] > 0 ? round($plan['valid'] / $plan['count'] * 100) : 0; @endphp
                            <div class="plan-coverage">
                                <a href="{{ route('admin.permissions', ['permission' => $plan['key']]) }}">{{ $plan['label'] }}</a>
                                <span class="muted text-small">{{ __('views.admin.permissions.who.plan', ['valid' => $plan['valid'], 'count' => $plan['count']]) }}</span>
                                <meter class="plan-meter" min="0" max="100" value="{{ $share }}" aria-label="{{ __('views.admin.permissions.review.plans.share', ['share' => $share]) }}"></meter>
                            </div>
                        @endforeach
                    @endif
                </div>
            </section>

            <section class="card" id="review-changes">
                <div class="card-header"><h2 class="card-title">{{ __('views.admin.permissions.review.changes.title') }}</h2></div>
                <div class="card-body">
                    <p class="muted">{{ $last ? __('views.admin.permissions.review.changes.since') : __('views.admin.permissions.review.changes.all') }}</p>
                    <ol class="change-list">
                        @forelse($changes as $change)
                            <li data-change="{{ $change->event }}" @if($loop->index >= 10) data-later hidden @endif>
                                <span class="change-when muted text-small" title="{{ $change->created_at }}">{{ $change->created_at->diffForHumans() }}</span>
                                <span>
                                    <strong>{{ data_get($change->properties, 'causer_label') ?? __('views.admin.activity.system') }}</strong>
                                    {{ Str::lcfirst(__('views.admin.activity.events.'.$change->event)) }}
                                    <strong>{{ data_get($change->properties, 'subject_label') }}</strong>
                                    @foreach((array) data_get($change->properties, 'roles_added') as $name)<span class="chip chip-added">+ {{ $name }}</span>@endforeach
                                    @foreach((array) data_get($change->properties, 'roles_removed') as $name)<span class="chip chip-removed">− {{ $name }}</span>@endforeach
                                </span>
                            </li>
                        @empty
                            <li class="review-clear"><x-icon name="check" width="16" height="16" /> {{ __('views.admin.permissions.review.changes.none') }}</li>
                        @endforelse
                    </ol>
                    @if($changes->count() > 10)
                        <button class="btn btn-ghost btn-sm mt-2" type="button" data-show-later>{{ __('views.admin.permissions.review.show_more', ['count' => $changes->count() - 10]) }}</button>
                    @endif
                    @can('activity.view')
                        <a class="btn btn-ghost btn-sm mt-3" href="{{ route('admin.activity', ['log' => 'roles']) }}">{{ __('views.admin.permissions.review.changes.all_activity') }}</a>
                    @endcan
                </div>
            </section>
        </div>
    </div>
@endsection
