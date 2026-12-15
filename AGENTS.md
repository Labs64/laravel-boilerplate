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
| Before pushing: the CI jobs `make check` skips (install without a database, tests without your `.env` or build, the generated CRUD screen), on a clean copy | `make ci` (`scripts/ci-local.sh`) |
| Fix code style | `docker compose exec laravel-env composer lint` |
| Build assets | `docker compose exec laravel-env npm run build` |
| Browser test of the running app (on the host, needs Node.js and Chrome) | `npm run smoke` |
| Retake the README screenshots (same needs, sample data) | `npm run screenshots` |
| Check an installation | `docker compose exec laravel-env php artisan app:doctor` |
| Generate an admin CRUD screen | `docker compose exec laravel-env php artisan app:make-feature Product` |
| Make an administrator | `docker compose exec laravel-env php artisan app:make-admin you@example.com` |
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
| Roles, their people and entitlements | `app/Http/Controllers/Admin/RoleController.php`, `resources/views/admin/roles`, `app/Support/Access.php` (role AND licence, with the reason), `app/Support/RoleAssignment.php` (who may hand out what), `entitlements` in `config/permissions.php` |
| Admin pages | `app/Http/Controllers/Admin`, `resources/views/admin` |
| CRUD screens | `AnnouncementController` is the example; settings in `config/gentelella.php`; the package screens extend `resources/views/vendor/gentelella/page.blade.php` |
| Sidebar and command palette | `config/menu.php` (the workspace of every user, then the administration groups), `app/Support/Menu.php` |
| A user's home page and the areas | `app/Http/Controllers/HomeController.php`, `resources/views/home.blade.php`; an area is a workspace item in `config/menu.php` with a permission listed under `areas` in `config/permissions.php`; `AnnouncementsController` is the example |
| Membership as users see it | `app/Support/Membership.php` (status, NetLicensing Shop link, plans), `resources/views/partials/membership-status.blade.php`, `app/Http/Controllers/MembershipController.php` |
| Sign-in, registration, social login | `app/Http/Controllers/Auth`, `config/auth.php` |
| Two-factor codes and passkeys (Laravel Fortify) | `app/Providers/FortifyServiceProvider.php`, `config/fortify.php`, the "Two-factor codes and passkeys" block in `routes/web.php`, `resources/views/account/two-factor.blade.php`, `resources/js/passkeys.js` |
| API (Sanctum tokens) | `routes/api.php`, `config/api.php`, `app/Http/Controllers/Api/V1`, `app/Http/Resources/V1`, `app/Http/Middleware/TokenCan.php`, `app/Http/Controllers/ApiTokenController.php` |
| A signed-in user's own account | `app/Http/Controllers/AccountController.php`, `resources/views/account` |
| The audit trail | `app/Support/Audit.php` (`Audit::log()`), `app/Observers/RoleObserver.php`, `app/Http/Controllers/Admin/ActivityController.php`, `config/activitylog.php` |
| What a role may do | `config/permissions.php` (the list), `groups` and `sensitive` in the same file (`app/Support/Permissions.php` reads them), `app/Http/Controllers/Admin/PermissionController.php` (who can do what, compare, review, CSV; `app/Support/AccessReview.php`), permissions added on the screen (`app/Http/Controllers/Admin/CustomPermissionController.php`, `app/Models/CustomPermission.php`, merged into the config at boot), `roles.permissions` (stored), `User::hasPermission()`; `app/Policies/Backend/BackendPolicy.php` lets in anyone with an administration permission (`User::mayEnterAdminArea()`); `admin.access` opens the dashboard |
| Licensing | `app/Http/Middleware/Protection.php`, `app/Helpers/Protection` (`Licensing`, the real driver `NetLicensing` and the offline `FakeLicensing`), `app/Models/Protection`, `app/Http/Controllers/MembershipController.php`, `app/Providers/ProtectionProvider.php`, `config/protection.php` (`enabled`, `app/Http/Middleware/LicensingEnabled.php`; `pricing`, the optional Pricing Table module whose features an entitlement may name: `[config key, FEATURE]`; `guide_url`, the setup guide in the wiki) |
| Guided tours | `resources/views/components/tour.blade.php` (`<x-tour>` in a page), `resources/js/tour.js`, `app/Http/Controllers/TourController.php` |
| Front end | `resources/js`, `resources/css`, entry points in `vite.config.js`; `resources/js/admin.js` mounts the shell of every signed-in page from the JSON in `resources/views/layouts/shell.blade.php`; `resources/views/admin/layouts/admin.blade.php` extends it |
| Global helpers | `app/helpers.php` (`meta`, `protection_*`, `isAdmin`, `redirectToDashboad`) |
| Interface texts | `lang/en.json`, `lang/en` |
| Tests | `tests/Feature`, `tests/Unit`, helpers in `tests/Concerns` |
| Docker | `docker-compose.yml`, `dockerfiles`, `Makefile` |

## Behaviour to preserve

- Accounts: registration, email confirmation, password reset and social login. Registration is switched by `ENABLE_REGISTRATION`; confirmation and the allowed Socialite providers are set in `config/auth.php`; password reset is always on. A social sign-up from a provider that does not vouch for the address stays unconfirmed and gets the confirmation mail; show only providers that have credentials.
- The account page: a user changes their name, their password (asking for the current one) and linked providers, turns on two-factor authentication (authenticator app, recovery codes) and adds passkeys (asking for the password again), signs out other devices, and deletes their account. A user with two-factor authentication gives the code after a social login too (`TwoFactorChallenge`). `REQUIRE_TWO_FACTOR_FOR_ADMINISTRATORS` lets only sessions with a second factor into the admin area. An account with a made-up address (`users.email_is_placeholder`) confirms at a linked provider instead of with a password, and keeps at least one usable provider. Changing a password ends other sessions (`AuthenticateSession` on the `web` and `admin` groups plus a cycled `remember_token`).
- Every signed-in user works in the shell: users land on Home (their areas, plan, account security, announcements), administrators on the dashboard. An area appears in the sidebar and on Home only for roles with its permission, and its route asks for it (`can:`).
- Admin area: dashboard (widgets follow the viewer's permissions), announcements, users (with restore and invitations), roles, permissions, membership, log viewer. Administrators have every permission; other roles have the ones ticked on their role page. Nobody changes or restores an account, hands out a role, or ticks a permission on a role that they lack themselves; only administrators touch administrators (tested). Impersonation is read-only, linking a provider included (tested).
- The Labs64 NetLicensing and GuideChimp integrations, and the "Supported by" footer line that credits them and the Labs64.IO Ecosystem. Keep that credit in the footers, not in the navigation.
- Existing installations upgrade in place: add migrations, never edit released ones, and keep table names.

## Security rules

Tests marked (tested) fail when the rule is broken. The others are on you.

- Admin routes go in the `admin` middleware group (tested), and each screen asks for its permission with `can:` (tested). Keep both: any administration permission opens the admin area, so without `can:` a role with any of them could open every screen. Keep `admin` in `config/gentelella.php`, or every CRUD screen becomes public.
- Anything that changes data uses POST, PUT, PATCH or DELETE in the `web` group, with `@csrf` (tested for routes). Ask for confirmation of destructive actions with `data-confirm`. The one exception is the NetLicensing Shop's return address (`membership/clear-cache`), a GET that clears the stored validation only for a signed link (`Membership::shopUrl()`).
- Validate request input. List writable attributes in `$fillable`; never unguard models (tested).
- Every way of signing in asks `User::signInRefusal()` before it signs anyone in: the password form and the step after it (`EnsureChallengedUserMaySignIn`), passkeys (`Passkeys::authorizeLoginUsing`), social login, confirmation and reset links (tested in `SignInRulesTest`, `TwoFactorTest` and `PasskeyTest`).
- No mail goes to a made-up address (`email_is_placeholder`): `User::routeNotificationForMail()` drops it, since `{id}@{provider}.com` is somebody else's domain (tested).
- A link or a provider does not replace a second factor: a password reset does not sign in a user with two-factor authentication, and a social login or a confirmation link asks for the code (tested).
- API routes go in `routes/api.php` and ask for their permissions with `token.can:` (`admin.access` plus the screen's permission for admin data). A token is a way of signing in: `Sanctum::authenticateAccessTokensUsing` in `AppServiceProvider` applies `signInRefusal()` (tested in `ApiTest`).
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
4. Run `make check`, and `make ci` before pushing. For changes to pages, scripts or styles, also build the assets and run `npm run smoke`.
5. Report what you ran and what you could not verify.

Commit, push and publish only when asked.

## Testing

- Feature tests use `RefreshDatabase` and the `CreatesUsers` trait: `createUser()`, `createAdmin()`, `cacheValidation()`.
- Tests never call external services. Use `Http::fake()` (see `RecaptchaTest`), mock Socialite (`SocialLoginTest`) or the NetLicensing transport (`NetLicensingTest`).
- NetLicensing: `useFakeLicensing()` answers like the offline driver (`FakeLicensing`, `NETLICENSING_DRIVER=fake`) with no network; `cacheValidation()` answers from the database. `NetLicensingTest` replaces the SDK's private `curl` property; `MembershipTest` replaces the `netlicensing` binding. Without one of these, the real network is called.
- Settings for tests are in `phpunit.xml`. Warnings and deprecations fail the run.
- `TranslationsTest` checks every literal `__('...')` key that looks like a key. Keys built at runtime (`__('prefix.'.$name)`) are not checked, so keep the parts in `lang`.
- Behaviour that needs a browser belongs in `scripts/browser-smoke.mjs`.

## Pitfalls

- Code that runs at boot (service providers, `CustomPermission::merge()`) must work without a database: Composer runs `package:discover` on install, before one exists, and CI installs that way. Catch the connection error and carry on with the configured defaults.
- Tests must not depend on your machine: your `.env`, the Docker database and mail hosts, or a built `public/build`. CI has none of them; `make ci` runs without them. Settings tests need go in `phpunit.xml` or the test itself.
- A test that lists every permission, menu entry or route breaks when `app:make-feature` adds one (the CI generator job). Assert what the test is about, not the whole list.
- Fortify's own routes are switched off (`Fortify::ignoreRoutes()`): the ones we use are declared in `routes/web.php` with our addresses, and a Fortify feature you add needs its routes declared there too. Sign-in is processed by Fortify's pipeline; `Fortify::authenticateUsing()` in `FortifyServiceProvider` applies `signInRefusal()`.
- `laravel/socialite` is held at `~5.30.0` on purpose: from 5.31 it needs `phpseclib` 4, while `robrichards/xmlseclibs` (NetLicensing's signature check; 4.x and 5.x fix its advisories) needs `phpseclib` 3. Lift the pin once `xmlseclibs` supports `phpseclib` 4, and check `composer audit` then. Socialite 5.30 builds a relative callback address from the request host, so `AppServiceProvider` anchors `services.*.redirect` to `APP_URL` (tested).
- Passkeys belong to the host of `APP_URL` and work only on HTTPS (or `localhost`). Set `PASSKEYS_RELYING_PARTY_ID` to share them across subdomains.

- `AuthenticateSession` in the `web` and `admin` groups signs out sessions whose password hash no longer matches, so tests that switch users call `actingAs()`, which resets that hash (`tests/TestCase.php`). A model hook cycles `remember_token` whenever the password changes.
- The account page lists devices only with `SESSION_DRIVER=database`; the `sessions` table exists but file sessions stay the default, so the list stays hidden until an installation switches.
- Email addresses are compared without case. Look users up with `User::whereEmailIs()` (the `users` auth provider, `App\Support\EmailUserProvider`, does it for sign-in and password reset) and validate with `App\Rules\UniqueEmail`, never `whereEmail()` or `unique:users` (tested). New addresses are stored in lower case; older mixed-case ones are kept, because an address can be a NetLicensing licensee number (`EmailAddressesTest`). `app:doctor` lists accounts whose addresses differ only in case.
- A new installation has licensing off (`NETLICENSING_ENABLED=false` in `.env.example`; the config default is on, so upgraded installations keep selling). Off fails closed: `User::hasAccess()` refuses everyone but `protection.except_roles` without asking NetLicensing, protected pages answer 404, and the membership pages, menu entries and plan cards disappear. When on, `.env.example` uses the offline driver (`NETLICENSING_DRIVER=fake`), which refuses to run in production. `phpunit.xml` turns licensing on with `netlicensing`; so do the production-like CI jobs.
- Every interface text goes through `__()` with a key in `lang` (literal keys are tested).
- `php artisan db:seed` is a reset, not an install: `database/seeders/Auth/UsersSeeder.php` and `database/seeders/Auth/RolesSeeder.php` truncate the `users` and `roles` tables. `php artisan app:setup` seeds only an empty database. Never run `db:seed` over data you want to keep.
- Some routes are registered depending on configuration (`auth.users.registration`, `auth.users.confirm_email`), and the membership route reads its module number at that time.
- `docker-compose.yml` overrides the database and mail hosts from `.env`.
- Table search of the CRUD engine needs `SupportCrudSearchOnMySql` on MariaDB and MySQL. SQLite tests alone won't catch database differences; CI also runs MariaDB and PostgreSQL.
- NetLicensing stores its answer in `protection_validations` until its TTL expires. Roles in `protection.except_roles` (administrators) always pass, so they cannot be used to test a refusal.
- NetLicensing connection errors: `Protection::TROUBLESHOOTING` has the status and credential hints, and `NetLicensing::returnUrl()` explains why a local return address goes through `localtest.me` (`NETLICENSING_SHOP_LOCAL_RETURN_HOST`), which `ReturnFromShop` sends on to `APP_URL`. NetLicensing refuses any return address that contains `localhost`, so `dest` is a path.
- `ReportByEmail` emails every reported exception when `APP_DEBUG_EMAILS` is set. Tests leave it empty; keep it empty locally.
- The theme gives many elements a `display` value. The `[hidden]` rule in `resources/css/app.scss` keeps `hidden` working.
- Protected roles (`Role::isProtected()`) can't be renamed or deleted, because code looks them up by name.
- There is no JavaScript or CSS linter. `npm run build` is the syntax gate; keep the file style by hand, and put behaviour that needs a browser in `scripts/browser-smoke.mjs`.

## CI and releases

- `.github/workflows/ci.yml` is the gate; `CI passed` summarizes it. Add new jobs to its `needs` list.
- `composer check` is the local gate, not the whole CI: CI also runs `composer audit`, dependency review, a `--no-dev` build with cached config and routes, and the Docker browser test.
- Pin actions to a commit with the version in a comment. Dependabot updates both.
- Releases are made by `.github/workflows/release.yml`. Don't create tags or releases unless asked.

## AI assistance

- Laravel Boost is a development dependency. Its guidelines are generated into the `laravel-boost-guidelines` block at the end of `AGENTS.md`, and `boost:update` replaces only that block. Keep this guide above it; `DocumentationTest` checks that it survives. `CLAUDE.md` is only a reference to `@AGENTS.md`: put nothing else in it.
- `boost.json` is configuration and stays in the repository. MCP settings are per developer, so they are not committed.
- Project skills in `.claude/skills` carry the steps for the jobs that repeat: `add-crud-screen`, `add-setting`, `add-language`, `add-licensed-feature`. Each ends with the checks to run.
- The other skills in `.claude/skills`, and their copies in `.junie/skills`, come from Laravel Boost: `boost.json` lists them and `boost:update` rewrites them. Don't edit them by hand.
- Design specs and implementation plans written by agents (for example Superpowers) go in `.superpowers/specs/` and `.superpowers/plans/`, which git ignores, not in `docs/`.

## Keep in step

- README: commands, settings and behaviour it describes (partly tested).
- `.env.example` and `phpunit.xml` for new settings.
- `PRODUCT.md` when the positioning or a product constraint changes.
- This file, when a convention or location changes (paths and commands are tested).
- The [wiki](https://github.com/Labs64/laravel-boilerplate/wiki) is a separate repository. Say when it needs an update.

===

<laravel-boost-guidelines>
=== foundation rules ===

# Laravel Boost Guidelines

## Foundational Context

This application is a Laravel application running on PHP 8.5. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `composer show --direct` to list direct dependencies with versions, or `composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain — don't wait until you're stuck.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If a frontend change doesn't show in the UI or you get a "Unable to locate file in Vite manifest" error, run `npm run build` or ask the user to run `npm run dev` or `composer run dev`.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

=== boost rules ===

# Laravel Boost

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists, including path-scoped framework guidelines under `.ai/rules/boost`. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Use TitleCase for Enum keys: `FavoritePerson`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.
- Activate the `deploying-to-cloud` skill whenever deploying to Laravel Cloud, configuring Cloud environments or resources, using the Cloud CLI, or troubleshooting Cloud deployments.

=== tests rules ===

# Test Enforcement

- Add or update tests for behavior and logic changes when a test provides meaningful regression coverage.
- Pure copy, styling, and layout-only changes do not require new or updated tests.
- When test coverage applies, run the affected tests and ensure they pass.
- Test the changed behavior and its important failure modes, but do not add tests beyond them.
- Read the `testing-best-practices` skill before writing tests.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `php artisan list` and check their parameters with `php artisan [command] --help`.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Model Creation

- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `php artisan make:model --help` to check the available options.

## APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test --format agent`, simply run `vendor/bin/pint --format agent` to fix any formatting issues.

=== phpunit/core rules ===

# PHPUnit

- This project uses PHPUnit. Create tests with `php artisan make:test --phpunit {name}`.
- Do not include the test suite directory in `{name}`. Use `SomeFeatureTest`, not `Feature/SomeFeatureTest`.
- Read the `testing-best-practices` skill for guidance on coverage, naming, structure, dependency isolation, and review.

## Running Tests

- Run the narrowest set of tests that covers the change. Pass a file path or `--filter=testName` to `php artisan test --compact`.
- Rerun a test after each change to it.
- Run `vendor/bin/phpunit` to call the test runner directly. It accepts the same file path and `--filter=testName` arguments.

</laravel-boost-guidelines>
