@extends('layouts.welcome')

@section('content')
    <h1>{{ config('app.name') }}</h1>

    @if(config('app.show_sample_users'))
    <div class="card public-panel">
        <p><strong>{{ __('views.welcome.sample_users') }}</strong></p>
        <p>{{ __('views.welcome.admin_user', ['email' => 'admin.laravel@labs64.com', 'password' => 'admin']) }}</p>
        <p>{{ __('views.welcome.demo_user', ['email' => 'demo.laravel@labs64.com', 'password' => 'demo']) }}</p>
    </div>
    @endif
@endsection
