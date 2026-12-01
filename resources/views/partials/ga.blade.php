{{-- Google Analytics 4: set GOOGLE_ANALYTICS_ID (G-XXXXXXXXXX) to switch it on. --}}
@if (config('analytics.google-analytics'))
    <script async src="https://www.googletagmanager.com/gtag/js?id={{ urlencode(config('analytics.google-analytics')) }}"></script>
    <script>
        window.dataLayer = window.dataLayer || [];
        function gtag() { dataLayer.push(arguments); }
        gtag('js', new Date());
        gtag('config', @json(config('analytics.google-analytics')));
    </script>
@endif
