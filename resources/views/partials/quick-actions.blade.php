{{-- Shortcuts to where this viewer's work starts (App\Support\Attention::quickActions). --}}
@if($quickActions)
    <nav class="quick-actions" aria-label="{{ __('views.admin.dashboard.quick.title') }}">
        @foreach($quickActions as $action)
            <a class="quick-action" href="{{ $action['href'] }}"><x-icon :name="$action['icon']" /><span>{{ __('views.admin.dashboard.quick.'.$action['key']) }}</span></a>
        @endforeach
    </nav>
@endif
