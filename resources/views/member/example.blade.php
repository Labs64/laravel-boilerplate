@extends('layouts.welcome')

@section('title', __('views.example.header'))

@section('content')
    <h1>{{ __('views.example.header') }}</h1>

    <div class="card public-panel">
        <p>{{ __('views.example.intro', ['name' => $user->name]) }}</p>

        {{-- A part of a page for members, in Blade: the same check as the route. --}}
        @protection(config('protection.membership.product_module_number'))
            <p>{{ __('views.example.members_only') }}</p>
        @endprotection
    </div>
@endsection
