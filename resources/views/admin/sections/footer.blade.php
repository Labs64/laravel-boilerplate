<footer class="footer">
    <span>&copy; {{ date('Y') }} {{ config('app.name') }}. {{ __('views.backend.section.footer.copyright') }}</span>
    @include('partials.locale-switcher')
    @include('partials.legal-links')
    @include('partials.supporters')
</footer>
