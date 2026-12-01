# Agent guide

Instructions for AI coding agents working on Laravel Boilerplate. People are welcome too. The [README](README.md) covers installation, [PRODUCT.md](PRODUCT.md) covers who the project is for.

This is a starter that other developers clone and change. Prefer clear, conventional code that is easy to replace over clever abstractions.

## Commands

Docker is the supported environment. Run PHP, Composer and Node commands in the `laravel-env` container.

| Task | Command |
| --- | --- |
| Start, installing if needed | `make up` |
| Run one test | `docker compose exec laravel-env php artisan test --filter=RolesTest` |
| All tests | `make test` |
| Code style, static analysis, tests | `make check` |
| Fix code style | `docker compose exec laravel-env composer lint` |
| Build assets | `docker compose exec laravel-env npm run build` |
| Browser test of the running app (on the host, needs Node.js and Chrome) | `npm run smoke` |
| Routes | `docker compose exec laravel-env php artisan route:list --except-vendor` |

Without Docker, use the same `composer` and `npm` commands directly. `make clean` deletes the database: ask before running it.

## Stack

Laravel 13, PHP 8.4+ (Docker runs 8.5; CI tests 8.4 to 8.6), Blade, Vite, Gentelella 4 (vanilla JavaScript and SCSS), ECharts. Data must work on SQLite, MariaDB/MySQL and PostgreSQL.

There is no Bootstrap, jQuery or SPA framework. Don't add one.

## Where things are

| Area | Files |
| --- | --- |
| Routes | `routes/web.php`, breadcrumbs in `routes/breadcrumbs.php` |
| Middleware, aliases, error handling | `bootstrap/app.php` |
| Admin pages | `app/Http/Controllers/Admin`, `resources/views/admin` |
| CRUD screens | `RoleController` is the example; settings in `config/gentelella.php`; the package screens extend `resources/views/vendor/gentelella/page.blade.php` |
| Sidebar and command palette | `config/menu.php`, `app/Support/Menu.php` |
| Sign-in, registration, social login | `app/Http/Controllers/Auth`, `config/auth.php` |
| Who may enter the admin area | `app/Policies/Backend/BackendPolicy.php` |
| Licensing | `app/Http/Middleware/Protection.php`, `app/Helpers/Protection`, `app/Models/Protection`, `app/Http/Controllers/MembershipController.php`, `app/Providers/ProtectionProvider.php`, `config/protection.php` |
| Front end | `resources/js`, `resources/css`, entry points in `vite.config.js`; `resources/js/admin.js` mounts the shell from the JSON in `resources/views/admin/layouts/admin.blade.php` |
| Global helpers | `app/helpers.php` (`meta`, `to_js`, `protection_*`, `isAdmin`, `redirectToDashboad`) |
| Interface texts | `lang/en.json`, `lang/en` |
| Tests | `tests/Feature`, `tests/Unit`, helpers in `tests/Concerns` |
| Docker | `docker-compose.yml`, `dockerfiles`, `Makefile` |

## Behaviour to preserve

- Accounts: registration, email confirmation, password reset and social login. Registration is switched by `ENABLE_REGISTRATION`; confirmation and the allowed Socialite providers are set in `config/auth.php`; password reset is always on.
- Admin area: dashboard, users (with restore), roles, permissions, log viewer.
- The Labs64 NetLicensing and GuideChimp integrations, and the "Supported by" footer line that credits them and the Labs64.IO Ecosystem. Keep that credit in the footers, not in the navigation.
- Existing installations upgrade in place: add migrations, never edit released ones, and keep table names.

## Security rules

Tests marked (tested) fail when the rule is broken. The others are on you.

- Admin routes go in the `admin` middleware group (tested). Keep `admin` in `config/gentelella.php`, or every CRUD screen becomes public.
- Anything that changes data uses POST, PUT, PATCH or DELETE in the `web` group, with `@csrf` (tested for routes). Ask for confirmation of destructive actions with `data-confirm`.
- Validate request input. List writable attributes in `$fillable`; never unguard models (tested).
- Every way of signing in asks `User::signInRefusal()` before it signs anyone in (tested in `tests/Feature/SignInRulesTest.php`).
- A user who may no longer sign in loses existing sessions through `EndRefusedSessions`. Keep it on the `web` and `admin` groups (tested).
- Social login links to an existing account by email only for providers in `auth.socialite.verified_email_providers` in `config/auth.php` (tested).
- Password reset and the confirmation mail must answer the same way whether or not an email address has an account (tested).
- Redirect only to this application's own pages. See `MembershipController::destination()`.
- A license check that fails blocks access. Never catch its exceptions in order to continue.
- Blade output uses `{{ }}`. Raw `{!! !!}` is limited to the files and counts in `tests/Unit/ConventionsTest.php` (tested). Adding one means raising that count.
- In JavaScript, write text with `textContent`, not `innerHTML` (tested). Check that an address read from the page is `http` or `https` before opening it (browser smoke).
- Read the environment with `env()` only in `config` (tested). Document new settings in `.env.example`.
- Never commit secrets. Sample accounts have public passwords and must not be created in production.

## Working method

1. Read the code involved and its tests before changing anything.
2. For a fix or a behaviour change, write the test first and see it fail for the expected reason.
3. Make the smallest change that solves the problem. Don't refactor unrelated code.
4. Run `make check`. For changes to pages, scripts or styles, also build the assets and run `npm run smoke`.
5. Report what you ran and what you could not verify.

Commit, push and publish only when asked.

## Testing

- Feature tests use `RefreshDatabase` and the `CreatesUsers` trait: `createUser()`, `createAdmin()`, `cacheValidation()`.
- Tests never call external services. Use `Http::fake()` (see `RecaptchaTest`), mock Socialite (`SocialLoginTest`) or the NetLicensing transport (`NetLicensingTest`).
- NetLicensing: `cacheValidation()` answers from the database. `NetLicensingTest` replaces the SDK's private `curl` property; `MembershipTest` replaces the `netlicensing` binding. Without one of these, the real network is called.
- Settings for tests are in `phpunit.xml`. Warnings and deprecations fail the run.
- `TranslationsTest` checks every literal `__('...')` key that looks like a key. Keys built at runtime (`__('prefix.'.$name)`) are not checked, so keep the parts in `lang`.
- Behaviour that needs a browser belongs in `scripts/browser-smoke.mjs`.

## Pitfalls

- Every interface text goes through `__()` with a key in `lang` (literal keys are tested).
- `php artisan db:seed` is a reset, not an install: `database/seeders/Auth/UsersSeeder.php` and `database/seeders/Auth/RolesSeeder.php` truncate the `users` and `roles` tables. `php artisan app:setup` seeds only an empty database. Never run `db:seed` over data you want to keep.
- Some routes are registered depending on configuration (`auth.users.registration`, `auth.users.confirm_email`), and the membership route reads its module number at that time.
- `docker-compose.yml` overrides the database and mail hosts from `.env`.
- Table search of the CRUD engine needs `SupportCrudSearchOnMySql` on MariaDB and MySQL. SQLite tests alone won't catch database differences; CI also runs MariaDB and PostgreSQL.
- NetLicensing stores its answer in `protection_validations` until its TTL expires. Roles in `protection.except_roles` (administrators) always pass, so they cannot be used to test a refusal.
- NetLicensing connection errors: `Protection::TROUBLESHOOTING` has the status and credential hints, and `NetLicensing::returnUrl()` explains why local return addresses are left out of shop tokens.
- `ReportByEmail` emails every reported exception when `APP_DEBUG_EMAILS` is set. Tests leave it empty; keep it empty locally.
- The theme gives many elements a `display` value. The `[hidden]` rule in `resources/css/app.scss` keeps `hidden` working.
- Protected roles (`Role::isProtected()`) can't be renamed or deleted, because code looks them up by name.
- There is no JavaScript or CSS linter. `npm run build` is the syntax gate; keep the file style by hand, and put behaviour that needs a browser in `scripts/browser-smoke.mjs`.

## CI and releases

- `.github/workflows/ci.yml` is the gate; `CI passed` summarizes it. Add new jobs to its `needs` list.
- `composer check` is the local gate, not the whole CI: CI also runs `composer audit`, dependency review, a `--no-dev` build with cached config and routes, and the Docker browser test.
- Pin actions to a commit with the version in a comment. Dependabot updates both.
- Releases are made by `.github/workflows/release.yml`. Don't create tags or releases unless asked.

## Keep in step

- README: commands, settings and behaviour it describes (partly tested).
- `.env.example` and `phpunit.xml` for new settings.
- `PRODUCT.md` when the positioning or a product constraint changes.
- This file, when a convention or location changes (paths and commands are tested).
- The [wiki](https://github.com/Labs64/laravel-boilerplate/wiki) is a separate repository. Say when it needs an update.
