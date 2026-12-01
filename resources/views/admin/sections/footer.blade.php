<footer class="footer">
    <span>&copy; {{ date('Y') }} {{ config('app.name') }}. {{ __('views.backend.section.footer.copyright') }}</span>
    @include('partials.supporters')
</footer>
