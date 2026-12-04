---
name: add-licensed-feature
description: Put a route, a part of a page, a job or a command of this Laravel Boilerplate app behind a NetLicensing license, and copy or delete the worked example.
---

# Add a licensed feature

Licensing is optional: the app runs without a NetLicensing account. A feature that
needs a licence asks `$user->hasAccess($moduleNumber)`, which uses the stored answer
until it expires and asks NetLicensing (or the offline driver) after that. Roles in
`protection.except_roles` (administrators) always pass.

**The rule:** a check that fails blocks access. Never catch its exception to carry on:
`hasAccess()` throws when NetLicensing cannot be asked, and the request or job fails.

The worked example is `app/Http/Controllers/LicensedExampleController.php`, its view in
`resources/views/member`, its route (`member.example`) and `tests/Feature/LicensedExampleTest.php`.

1. **A route** — the `protection` middleware, with the module number and the name of
   the page that tells the user why they are not let in:

   ```php
   Route::get('member/reports', ReportController::class)
       ->middleware('protection:'.config('protection.membership.product_module_number').',protection.membership.failed')
       ->name('member.reports');
   ```

   Use the module number of the feature if it has its own: put it in `config/protection.php`
   (read from `.env` there, see the `add-setting` skill).

   **One feature of a Pricing Table plan** — a third argument names the feature (the SKU
   number in NetLicensing), and `hasAccess()` takes it too:

   ```php
   ->middleware('protection:'.config('protection.pricing.product_module_number').',protection.membership.failed,REPORTS')
   ```

   ```php
   $user->hasAccess(config('protection.pricing.product_module_number'), 'REPORTS');
   protection_validate($user)->quota(config('protection.pricing.product_module_number'), 'PROJECTS'); // -1: unlimited
   ```

   For a permission, the entitlement in `config/permissions.php` is
   `['protection.pricing.product_module_number', 'REPORTS']`. In test mode the features
   come from `fake.features` in `config/protection.php`. The developer's setup is in the
   wiki: https://github.com/Labs64/laravel-boilerplate/wiki/NetLicensing-Setup

2. **A part of a page** — in Blade, the same check:

   ```blade
   @protection(config('protection.membership.product_module_number'))
       Members only.
   @endprotection
   ```

3. **A job or a command** — ask where it starts and let the exception stop it:

   ```php
   public function handle(): void
   {
       if (! $this->user->hasAccess(config('protection.membership.product_module_number'))) {
           return; // not licensed: nothing to do
       }

       // ...
   }
   ```

4. **Develop it offline.** Licensing must be on (`NETLICENSING_ENABLED=true`; off, every licensed feature is closed and hidden). `NETLICENSING_DRIVER=fake` answers `valid`, `invalid`, `expired`
   or `error` without network (`NETLICENSING_FAKE_STATE`, or per user in `protection.fake.users`).
   In tests use `$this->useFakeLicensing('valid')`.

5. **Test the four answers** like `LicensedExampleTest`: guests are sent to sign in, a
   licensed user gets in, an unlicensed one is sent to `protection.membership.failed`, an
   error blocks (`assertInternalServerError()`), and an administrator passes.

6. **Delete the example** when you do not need it: the route block `member/example` in
   `routes/web.php`, `LicensedExampleController`, `resources/views/member`,
   `tests/Feature/LicensedExampleTest.php` and the `views.example.*` texts in `lang/en.json`.
   Nothing else refers to it.

7. **Checks** — `docker compose exec laravel-env composer check`.
