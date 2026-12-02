@extends('layouts.shell')

@section('title', __('views.example.header'))

@section('content')
    <section class="card">
        <div class="card-body">
            <p>{{ __('views.example.intro', ['name' => $user->name]) }}</p>

            {{-- A part of a page for members, in Blade: the same check as the route. --}}
            @protection(config('protection.membership.product_module_number'))
                <p style="margin-top: 12px">{{ __('views.example.members_only') }}</p>
            @endprotection
        </div>
    </section>
@endsection
