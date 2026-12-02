@if(config('legal.pages'))
    <span class="legal-links">
        <a href="{{ route('legal.terms') }}">{{ __('views.legal.terms') }}</a>
        <span aria-hidden="true">&middot;</span>
        <a href="{{ route('legal.privacy') }}">{{ __('views.legal.privacy') }}</a>
    </span>
@endif
