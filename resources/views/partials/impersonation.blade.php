@if(session('impersonator_id'))
    <div class="impersonation-banner" role="status">
        <span>{{ __('views.impersonation.banner', ['name' => auth()->user()?->name]) }}</span>
        <form method="POST" action="{{ route('impersonation.stop') }}">
            @csrf
            <button class="btn btn-sm" type="submit">{{ __('views.impersonation.stop') }}</button>
        </form>
    </div>
@endif
