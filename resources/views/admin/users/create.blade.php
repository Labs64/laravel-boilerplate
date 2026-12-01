@extends('admin.layouts.admin')

@section('title', __('views.admin.users.create.title'))

@section('content')
    <div class="card form-narrow">
        <div class="card-body">
            <form method="POST" action="{{ route('admin.users.store') }}">
                @csrf

                <x-field name="name" :label="__('views.admin.users.create.name')" required data-mark-required />
                <x-field name="email" type="email" :label="__('views.admin.users.create.email')" required data-mark-required />

                <p class="card-note">{{ __('views.admin.users.create.help') }}</p>

                <div class="row-actions" style="justify-content: flex-start">
                    <button type="submit" class="btn btn-primary">{{ __('views.admin.users.create.save') }}</button>
                    <a class="btn btn-outline" href="{{ route('admin.users') }}">{{ __('views.admin.users.create.cancel') }}</a>
                </div>
            </form>
        </div>
    </div>
@endsection
