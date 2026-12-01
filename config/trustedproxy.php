<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Trusted Proxies
    |--------------------------------------------------------------------------
    |
    | Addresses of the reverse proxy or load balancer in front of the
    | application, comma separated (single addresses or ranges such as
    | 10.0.0.0/8), or "*" for any sender. Laravel reads this value for every
    | request. Only requests that come from these addresses may tell the
    | application the visitor's address and whether they used HTTPS.
    |
    | By default nobody is trusted: behind a proxy that ends HTTPS, links then
    | use "http" and every visitor appears to have the proxy's address, which
    | also puts them in one rate limit. "*" is only safe when the application
    | cannot be reached except through the proxy.
    |
    */

    'proxies' => env('TRUSTED_PROXIES') ?: null,
];
