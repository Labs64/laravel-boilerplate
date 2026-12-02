@extends('layouts.shell')

@section('title', __('views.errors.403.role_title'))

@section('page-header')
@endsection

@section('content')
    <section class="refusal" aria-labelledby="refusal-title">
        <x-icon name="lock" width="28" height="28" />
        <h1 id="refusal-title">{{ __('views.errors.403.role_title') }}</h1>
        <p class="refusal-reason">
            @if($reason)
                {{ $reason }}
            @elseif($permission)
                {{ __('views.errors.403.needs', ['permission' => $permission]) }}
            @else
                {{ __('views.errors.403.message') }}
            @endif
        </p>
        <p class="muted">{{ __('views.errors.403.ask') }}</p>
        <div class="actions">
            <a class="btn btn-primary" href="{{ route('home') }}">{{ __('views.errors.403.home') }}</a>
        </div>
    </section>
@endsection
