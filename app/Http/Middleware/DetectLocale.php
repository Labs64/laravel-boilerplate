<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\Response;

class DetectLocale
{
    /** @var Collection<int, string> The allowed locales. */
    protected Collection $locales;

    public function __construct()
    {
        $this->locales = collect(explode(',', (string) config('app.locales')))->push(config('app.locale'));
    }

    /** The locale of the session, or else the visitor's preferred one, or the default. */
    public function handle(Request $request, Closure $next): Response
    {
        $locale = session('session.locale');

        if (! $this->check($locale)) {
            $locale = $this->detectLocale($request);
        }

        session(['session.locale' => $locale]);

        app()->setLocale($locale);

        return $next($request);
    }

    /** Whether the locale is allowed. */
    public function check(mixed $locale): bool
    {
        if (! $locale) {
            return false;
        }

        return $this->locales->contains($locale);
    }

    /** The first allowed language of the Accept-Language header, or the default locale. */
    protected function detectLocale(Request $request): string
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
