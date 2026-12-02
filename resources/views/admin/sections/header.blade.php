<header class="topbar">
    <div class="topbar-left">
        <button class="sidebar-toggle" type="button" aria-label="{{ __('views.backend.section.header.toggle_menu') }}" aria-controls="sidebar" aria-expanded="false">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
        </button>
        @if(Breadcrumbs::exists())
            {!! Breadcrumbs::render() !!}
        @endif
    </div>

    <button class="btn btn-outline palette-button" type="button" data-open-palette aria-keyshortcuts="Control+K Meta+K">
        <x-icon name="search" />
        <span class="palette-label">{{ __('views.palette.title') }}</span>
        <kbd>⌘K</kbd>
    </button>

    <div class="topbar-right">
        @hasstack('tour')
            <button class="btn btn-ghost guided-tour" type="button">
                <x-icon name="tour" />
                <span class="tour-label">{{ __('views.welcome.guide') }}</span>
            </button>
        @endif

        <button class="tb-btn theme-toggle" type="button" aria-label="{{ __('views.backend.section.header.toggle_theme') }}" title="{{ __('views.backend.section.header.toggle_theme') }}" aria-pressed="false">
            <svg class="theme-icon-light" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M4.93 19.07l1.41-1.41M17.66 6.34l1.41-1.41"/></svg>
            <svg class="theme-icon-dark" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
        </button>

        <details class="user-menu">
            {{-- The name it shows starts the name it is called by, for voice control. --}}
            <summary>
                <img src="{{ auth()->user()->avatar }}" alt="">
                <span class="user-name">{{ auth()->user()->name }}</span>
                <span class="visually-hidden">, {{ __('views.backend.section.header.account') }}</span>
            </summary>
            <div class="user-menu-panel">
                <a class="menu-item" href="{{ route('account') }}">
                    <x-icon name="users" width="14" height="14" />
                    {{ __('views.account.nav') }}
                </a>
                @if(config('protection.enabled'))
                    <a class="menu-item" href="{{ route('protection.membership') }}">
                        <x-icon name="star" width="14" height="14" />
                        {{ __('views.membership.title') }}
                    </a>
                @endif
                <form method="POST" action="{{ route('logout') }}" id="logout-form">
                    @csrf
                    <button type="submit" class="menu-item">
                        <x-icon name="logout" width="14" height="14" />
                        {{ __('views.backend.section.header.menu_0') }}
                    </button>
                </form>
            </div>
        </details>
    </div>
</header>
