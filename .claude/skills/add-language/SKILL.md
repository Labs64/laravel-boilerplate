---
name: add-language
description: Add a locale to this Laravel Boilerplate app — the JSON interface texts, the validation files and the list of selectable locales.
---

# Add a language

Only English ships. Every interface text goes through `__()`: the application's own
keys are in `lang/en.json`, Laravel's validation texts are in `lang/en`.
The browser's language picks the first locale through
`app/Http/Middleware/DetectLocale.php`. Once a second locale is offered, a switcher
(`resources/views/partials/locale-switcher.blade.php`, `LocaleController`) appears
and keeps the visitor's choice in the session.

1. **Copy the interface texts** to `lang/<locale>.json` with the same keys as
   `lang/en.json`, translated. The English file stays the reference: a key that is
   missing elsewhere shows the key itself, and `TranslationsTest` keeps checking
   English only.

2. **Copy Laravel's files** `lang/en/validation.php` and `lang/en/exceptions.php`
   to `lang/<locale>/`. There is no `auth.php` or `passwords.php` to copy: those
   texts are keys in `lang/en.json` in this project.

3. **Offer the locale**: set `APP_ADDITIONAL_LOCALES=<locale>` in `.env` and
   `.env.example`. `DetectLocale` chooses the browser's language only from this list
   plus `config('app.locale')`, which is also what it falls back to.

   A language written from right to left must be in `rtl_locales` in `config/app.php`
   (Arabic, Persian, Hebrew and Urdu are). The pages then get `dir="rtl"`; the
   stylesheet uses logical properties, so the layout mirrors itself.

4. **Test it** where the new files carry behaviour: `app()->setLocale('<locale>')`
   and request a page that uses both a JSON key and a validation message.

5. **Check**

   ```bash
   docker compose exec laravel-env composer check
   ```

Some CRUD table texts of the package cannot be translated yet. Leave them as they
are rather than editing files in `vendor`.
