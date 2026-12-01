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
            @yield('content')
        </main>

        <footer class="public-credits">
            {{ __('views.welcome.credits') }}
            <a href="https://l64.cc/nlaff/VXZPYHCTC" target="_blank" rel="noopener" title="Online Software License Management">Labs64 NetLicensing</a>
            &bull;
            <a href="https://www.labs64.com/guidechimp/" target="_blank" rel="noopener" title="Interactive Guided Product Tours">GuideChimp</a>
        </footer>
    </div>
@endsection
