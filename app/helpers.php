<?php

use App\Helpers\Meta\Factories\MetaPropertyFactory;
use App\Helpers\Meta\Factories\MetaTagFactory;
use App\Helpers\Meta\Meta;
use App\Models\Auth\User\User;
use App\Models\Protection\ProtectionShopToken;
use App\Models\Protection\ProtectionValidation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use NetLicensing\Context;

/**
 * Global helpers file with misc functions.
 */
if (! function_exists('meta')) {
    /**
     * Access the meta helper.
     */
    function meta(): Meta
    {
        return app('meta');
    }
}

if (! function_exists('meta_tag')) {
    /**
     * Access the meta tags helper.
     *
     * @param  array<string, mixed>  $attributes
     */
    function meta_tag(?string $name = null, mixed $content = null, array $attributes = []): MetaTagFactory
    {
        return app('meta')->tag($name, $content, $attributes);
    }
}

if (! function_exists('meta_property')) {
    /**
     * Access the meta properties helper.
     *
     * @param  array<string, mixed>  $attributes
     */
    function meta_property(?string $name = null, mixed $content = null, array $attributes = []): MetaPropertyFactory
    {
        return app('meta')->property($name, $content, $attributes);
    }
}

if (! function_exists('protection_context')) {
    function protection_context(): Context
    {
        return app('netlicensing')->context();
    }
}

if (! function_exists('protection_context_basic_auth')) {
    function protection_context_basic_auth(): Context
    {
        return app('netlicensing')->context(Context::BASIC_AUTHENTICATION);
    }
}

if (! function_exists('protection_context_api_key')) {
    function protection_context_api_key(): Context
    {
        return app('netlicensing')->context(Context::APIKEY_IDENTIFICATION);
    }
}

if (! function_exists('protection_shop_token')) {
    function protection_shop_token(User $user, ?string $successUrl = null, ?string $cancelUrl = null, ?string $successUrlTitle = null, ?string $cancelUrlTitle = null): ProtectionShopToken
    {
        return app('netlicensing')->createShopToken($user, $successUrl, $cancelUrl, $successUrlTitle, $cancelUrlTitle);
    }
}

if (! function_exists('protection_validate')) {
    function protection_validate(User $user, bool $fresh = false): ProtectionValidation
    {
        return app('netlicensing')->validate($user, $fresh);
    }
}

if (! function_exists('__trans_choice')) {
    /**
     * Translates the given message based on a count from json key.
     *
     * @param  Countable|int|float|array<mixed>  $number
     * @param  array<string, mixed>  $replace
     */
    function __trans_choice(string $key, Countable|int|float|array $number, array $replace = [], ?string $locale = null): string
    {
        return trans_choice(__($key), $number, $replace, $locale);
    }
}

if (! function_exists('isAdmin')) {
    /** Whether the signed-in user is an administrator; false for guests. */
    function isAdmin(): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->hasRole('administrator');
    }
}

if (! function_exists('redirectToDashboad')) {
    /** Administrators to the admin area, everybody else to $default. */
    function redirectToDashboad(string $default = '/'): RedirectResponse
    {
        if (isAdmin()) {
            return redirect('/admin');
        }

        return redirect($default);
    }
}
