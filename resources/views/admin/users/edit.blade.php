@extends('admin.layouts.admin')

@section('title', __('views.admin.users.edit.title', ['name' => $user->name]))

@section('content')
    <div class="card form-narrow">
        <div class="card-body">
            <form method="POST" action="{{ route('admin.users.update', $user->id) }}">
                @csrf
                @method('PUT')

                <x-field name="name" :label="__('views.admin.users.edit.name')" :value="$user->name" required data-mark-required />
                <x-field name="email" type="email" :label="__('views.admin.users.edit.email')" :value="$user->email" required data-mark-required />

                @if(!$user->hasRole('administrator'))
                    <div class="form-group check-list">
                        @foreach(['active', 'confirmed'] as $flag)
                            <label class="form-check">
                                <input type="checkbox" name="{{ $flag }}" value="1" @checked($user->{$flag})>
                                {{ __("views.admin.users.edit.{$flag}") }}
                            </label>
                        @endforeach
                    </div>
                @endif

                <x-field name="password" type="password" :label="__('views.admin.users.edit.password')" :help="__('views.admin.users.edit.password_help')" autocomplete="new-password" />
                <x-field name="password_confirmation" type="password" :label="__('views.admin.users.edit.confirm_password')" autocomplete="new-password" />

                <fieldset class="form-group border-0">
                    <legend class="form-label">{{ __('views.admin.users.edit.roles') }}</legend>
                    <p class="form-hint">{{ __('views.admin.users.edit.roles_hint') }}</p>
                    {{-- Always sent, so unchecking every role removes them all. --}}
                    <input type="hidden" name="roles[]" value="">
                    <div class="check-list">
                        @foreach($roles as $role)
                            <label class="form-check role-check">
                                <input type="checkbox" name="roles[]" value="{{ $role->id }}" @checked($user->roles->contains($role->id))>
                                <span><strong>{{ $role->name }}</strong>
                                    @if($role->description)<br><small class="muted">{{ $role->description }}</small>@endif
                                </span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>

                <div class="row-actions row-actions-start">
                    <button type="submit" class="btn btn-primary">{{ __('views.admin.users.edit.save') }}</button>
                    <a class="btn btn-outline" href="{{ route('admin.users') }}">{{ __('views.admin.users.edit.cancel') }}</a>
                </div>
            </form>
        </div>
    </div>
@endsection
