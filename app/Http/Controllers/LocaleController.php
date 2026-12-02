<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * The language a visitor chooses, kept in the session for DetectLocale. Only
 * the locales the application allows (APP_LOCALES) are accepted.
 */
class LocaleController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $locales = collect(explode(',', (string) config('app.locales')))
            ->push(config('app.locale'))
            ->filter()
            ->unique()
            ->all();

        $data = $request->validate([
            'locale' => ['required', 'string', Rule::in($locales)],
        ]);

        session(['session.locale' => $data['locale']]);

        return back();
    }
}
