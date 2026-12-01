<?php

/*
 * Google invisible reCAPTCHA. Switch it on for registration with
 * REGISTRATION_CAPTCHA_STATUS=true (see config/auth.php).
 */
return [
    'siteKey' => env('INVISIBLE_RECAPTCHA_SITEKEY'),
    'secretKey' => env('INVISIBLE_RECAPTCHA_SECRETKEY'),
    'hideBadge' => env('INVISIBLE_RECAPTCHA_BADGEHIDE', false),
];
