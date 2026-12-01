<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class DetectLocale
{
    /**
     * Locale Cookie name.
     *
     * @var mixed
     */
    protected $cookie;

    /**
     * Allowed locales list.
     *
     * @var Collection<int, string>
     */
    protected $locales;

    /**
     * DetectLocale constructor.
     */
    public function __construct()
    {
        $this->cookie = config('app.locale_cookie');

        $this->locales = collect(explode(',', (string) config('app.locales')))->push(config('app.locale'));
    }

    /**
     * Handle an incoming request.
     *
     * @param  Request  $request
     * @return mixed
     */
    public function handle($request, Closure $next)
    {
        $locale = session('session.locale');

        if (! $this->check($locale)) {
            $locale = $this->detectLocale($request);
        }

        session(['session.locale' => $locale]);

        to_js(['locale' => $locale]);

        app()->setLocale($locale);

        return $next($request);
    }

    /**
     * Check if locale is allowed
     *
     * @return bool
     */
    public function check($locale)
    {
        if (! $locale) {
            return false;
        }

        return $this->locales->contains($locale);
    }

    /**
     * Get languages from "HTTP_ACCEPT_LANGUAGE"
     *
     * @param  Request  $request
     * @return Collection
     */
    protected function detectLocale($request)
    {
        preg_match_all('/([[:alpha:]]{1,8})(-([[:alpha:]|-]{1,8}))?(\s*;\s*q\s*=\s*(1\.0{0,3}|0\.\d{0,3}))?\s*(,|$)/i', (string) $request->server('HTTP_ACCEPT_LANGUAGE'), $languages, PREG_SET_ORDER);

        $languages = collect($languages);

        $detectedLocale = config('app.locale');

        foreach ($languages as $language) {
            $locale = strtolower($language[1]);

            if ($this->locales->contains($locale)) {
                $detectedLocale = $locale;
                break;
            }
        }

        return $detectedLocale;
    }
}
