{{-- Google invisible reCAPTCHA: the submit button runs the check, then submits its form. --}}
@props(['form'])
<button type="submit" {{ $attributes->class('g-recaptcha') }}
        data-sitekey="{{ config('captcha.siteKey') }}"
        data-callback="submitWithRecaptcha"
        @if(config('captcha.hideBadge')) data-badge="inline" @endif>{{ $slot }}</button>

@push('head')
    @if(config('captcha.hideBadge'))
        <style>.grecaptcha-badge { display: none; }</style>
    @endif
    <script src="https://www.google.com/recaptcha/api.js" async defer></script>
    <script>
        function submitWithRecaptcha() {
            const form = document.getElementById(@json($form));

            if (form.reportValidity()) {
                form.submit();
            } else {
                grecaptcha.reset();
            }
        }
    </script>
@endpush
