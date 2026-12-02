@extends('layouts.app')

@section('page')
    <div class="public-page">
        <nav class="public-nav">
            <a class="btn btn-ghost" href="{{ route('protection.membership') }}">{{ __('views.welcome.member_area') }}</a>

            @guest
                @if(config('auth.users.registration'))
                    <a class="btn btn-ghost" href="{{ url('/register') }}">{{ __('views.welcome.register') }}</a>
                @endif
                <a class="btn btn-primary" href="{{ url('/login') }}">{{ __('views.welcome.login') }}</a>
            @else
                @hasstack('tour')
                    <button class="btn btn-ghost guided-tour" type="button">
                        <x-icon name="tour" />
                        <span class="tour-label">{{ __('views.welcome.guide') }}</span>
                    </button>
                @endif
                <a class="btn btn-ghost" href="{{ route('account') }}">{{ __('views.account.nav') }}</a>

                @if(auth()->user()->hasRole('administrator'))
                    <a class="btn btn-primary" href="{{ url('/admin') }}">{{ __('views.welcome.admin') }}</a>
                @endif
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="btn btn-ghost">{{ __('views.welcome.logout') }}</button>
                </form>
            @endguest
        </nav>

        <main class="public-main">
            @include('partials.flash')
            @yield('content')
        </main>

        <footer class="public-credits">
            @include('partials.legal-links')
            @include('partials.supporters')
        </footer>

        @stack('tour')
    </div>
@endsection
