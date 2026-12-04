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
        @if(config('app.repository_badge') && config('app.repository'))
            @php($stars = app(\App\Support\RepositoryStars::class)->count())
            <a class="repo-badge" href="{{ config('app.repository') }}" target="_blank" rel="noopener"
               aria-label="{{ $stars === null ? __('views.backend.section.header.repository') : trans_choice('views.backend.section.header.repository_stars', $stars, ['count' => $stars]) }} {{ __('views.common.opens_new_tab') }}">
                <svg width="16" height="16" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true"><path d="M8 0C3.58 0 0 3.58 0 8c0 3.54 2.29 6.53 5.47 7.59.4.07.55-.17.55-.38 0-.19-.01-.82-.01-1.49-2.01.37-2.53-.49-2.69-.94-.09-.23-.48-.94-.82-1.13-.28-.15-.68-.52-.01-.53.63-.01 1.08.58 1.23.82.72 1.21 1.87.87 2.33.66.07-.52.28-.87.51-1.07-1.78-.2-3.64-.89-3.64-3.95 0-.87.31-1.59.82-2.15-.08-.2-.36-1.02.08-2.12 0 0 .67-.21 2.2.82.64-.18 1.32-.27 2-.27.68 0 1.36.09 2 .27 1.53-1.04 2.2-.82 2.2-.82.44 1.1.16 1.92.08 2.12.51.56.82 1.27.82 2.15 0 3.07-1.87 3.75-3.65 3.95.29.25.54.73.54 1.48 0 1.07-.01 1.93-.01 2.2 0 .21.15.46.55.38A8.013 8.013 0 0016 8c0-4.42-3.58-8-8-8z"/></svg>
                <span class="repo-badge-label" aria-hidden="true">GitHub</span>
                @if($stars !== null)
                    <span class="repo-badge-count" aria-hidden="true"><svg width="12" height="12" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2.5l2.9 6.1 6.6.8-4.9 4.6 1.3 6.6L12 17.3l-5.9 3.3 1.3-6.6L2.5 9.4l6.6-.8z"/></svg>{{ \App\Support\RepositoryStars::short($stars) }}</span>
                @endif
            </a>
        @endif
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
