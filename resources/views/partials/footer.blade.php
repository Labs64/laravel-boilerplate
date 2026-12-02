{{-- The footer of every page: copyright on one side, the language, legal pages and the Labs64 credit on the other. --}}
<footer class="footer {{ $class ?? '' }}">
    <span>&copy; {{ date('Y') }} {{ config('app.name') }}. {{ __('views.footer.copyright') }}</span>
    <span class="footer-end">
        @include('partials.locale-switcher')
        @include('partials.legal-links')
        @include('partials.supporters')
    </span>
</footer>
