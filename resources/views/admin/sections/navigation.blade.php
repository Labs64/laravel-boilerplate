<aside class="sidebar" id="sidebar" aria-label="{{ __('views.backend.section.navigation.label') }}">
    <div class="sidebar-brand">
        <a href="{{ route('admin.dashboard') }}">
            <div class="brand-icon" aria-hidden="true">{{ mb_substr(config('app.name'), 0, 1) }}</div>
            <div class="brand-name" title="{{ config('app.name') }}">{{ config('app.name') }}</div>
        </a>
    </div>

    {{-- Entries come from config/menu.php --}}
    <nav class="sidebar-nav">
        @foreach(app(\App\Support\Menu::class)->groups() as $group)
            <div class="nav-group">
                <div class="nav-label">{{ $group['label'] }}</div>
                @foreach($group['items'] as $item)
                    <a class="nav-link{{ $item['active'] ? ' active' : '' }}" href="{{ $item['href'] }}"
                       @if($item['active']) aria-current="page" @endif
                       @if($item['external']) target="_blank" rel="noopener" @endif
                       @if($item['title']) title="{{ $item['title'] }}" @endif>
                        <x-icon :name="$item['icon']" />
                        <span class="nav-text">{{ $item['label'] }}</span>
                    </a>
                @endforeach
            </div>
        @endforeach
    </nav>

    <div class="sidebar-footer">
        <div class="sidebar-user">
            <img class="avatar" src="{{ auth()->user()->avatar }}" alt="">
            <div class="sidebar-user-info">
                <div class="name">{{ auth()->user()->name }}</div>
            </div>
        </div>
    </div>
</aside>
