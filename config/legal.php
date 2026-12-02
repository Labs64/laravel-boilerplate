<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Legal pages
    |--------------------------------------------------------------------------
    |
    | "pages" publishes /terms and /privacy, written in Markdown in
    | resources/markdown/legal, and links them in the footers. Replace the
    | sample texts with your own before you switch them on.
    |
    | "accept_at_registration" adds a box to the registration form that must be
    | ticked, and stores the time in users.terms_accepted_at. It needs the pages.
    | Sign-ups through a social provider are not asked.
    |
    */

    'pages' => (bool) env('LEGAL_PAGES', false),

    'accept_at_registration' => (bool) env('LEGAL_ACCEPT_AT_REGISTRATION', false),
];
