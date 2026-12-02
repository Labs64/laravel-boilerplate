{{-- The header and tabs of the permissions overview. --}}
@section('page-header')
    <div class="page-header">
        <div class="page-header-row">
            <div>
                <h1 class="page-title">{{ __('views.admin.permissions.title') }}</h1>
                <p class="page-subtitle">{{ __('views.admin.permissions.intro') }}</p>
            </div>
            <a class="btn btn-outline" href="{{ route('admin.permissions.export') }}" download>
                <x-icon name="download" width="16" height="16" /> {{ __('views.admin.permissions.export') }}
            </a>
        </div>
        <nav class="tabs-underline overview-tabs" aria-label="{{ __('views.admin.permissions.title') }}">
            @foreach(['admin.permissions' => 'who', 'admin.permissions.compare' => 'compare', 'admin.permissions.review' => 'review', 'admin.permissions.custom' => 'custom'] as $route => $tab)
                <a class="tab @if(request()->routeIs($route)) active @endif" href="{{ route($route) }}" @if(request()->routeIs($route)) aria-current="page" @endif>{{ __("views.admin.permissions.tabs.{$tab}") }}</a>
            @endforeach
        </nav>
    </div>
@endsection
