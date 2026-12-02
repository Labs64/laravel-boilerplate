# Laravel Boilerplate

[![CI](https://github.com/Labs64/laravel-boilerplate/actions/workflows/ci.yml/badge.svg)](https://github.com/Labs64/laravel-boilerplate/actions/workflows/ci.yml)
[![Laravel 13](https://img.shields.io/badge/Laravel-13-f05340.svg)](https://laravel.com)
[![PHP 8.4+](https://img.shields.io/badge/PHP-8.4%2B-8892BF.svg)](composer.json)
[![Latest Stable Version](https://poser.pugx.org/labs64/laravel-boilerplate/v/stable.svg)](https://packagist.org/packages/labs64/laravel-boilerplate)
[![Total Downloads](https://poser.pugx.org/labs64/laravel-boilerplate/d/total.svg)](https://packagist.org/packages/labs64/laravel-boilerplate)
[![License](https://poser.pugx.org/labs64/laravel-boilerplate/license.svg)](https://packagist.org/packages/labs64/laravel-boilerplate)

A starter project for Laravel applications and their portal. Sign-in, account pages, user management, an admin area and guided tours are already built, so you can start with the features that make your app yours. Licensing is included as an optional extra.

<p align="center"><img src="assets/laravel-boilerplate-hero.svg" alt="Laravel Boilerplate: a stack of ready layers (Docker environment, Laravel 13, accounts, admin area, licensing and tours) with your idea going on top." width="880"></p>

## What you get

| | |
| --- | --- |
| **Accounts** | Registration with email confirmation, password reset, social login, two-factor authentication (authenticator app and recovery codes) and passkeys, an account page (name, password, linked providers, devices with `SESSION_DRIVER=database`, deletion), invisible reCAPTCHA |
| **Admin area** | Dashboard, users, roles and what each role may do (permissions), invitation of new users, restore of deleted users, log viewer, search, command palette (Cmd+K / Ctrl+K) |
| **CRUD screens** | Generated from a model, with server-side tables, search and CSV export |
| **Guided tours** | Built into the interface, with steps for each page and the finished tours remembered per user, using [GuideChimp](https://www.labs64.com/guidechimp/) |
| **Extras** | Translations, meta tags, Gravatar, Google Analytics, error reports by email |
| **Developer tools** | Docker environment, tests, browser smoke test, code style, static analysis, GitHub Actions, [Laravel Boost](https://laravel.com/docs/13.x/boost) for AI-assisted development |
| **Licensing** (optional) | Membership plans and access control with [Labs64 NetLicensing](https://netlicensing.io/?utm_source=Laravel_Boilerplate&utm_medium=github&utm_campaign=laravel_boilerplate&utm_content=readme) |

<table>
  <tr>
    <td width="50%"><img src="assets/screenshots/sign-in.png" alt="The sign-in page with a link to register and to reset a password"><br><sub>Sign-in, registration and password reset</sub></td>
    <td width="50%"><img src="assets/screenshots/dashboard.png" alt="The admin dashboard with user counts, log statistics and a sidebar"><br><sub>Admin dashboard</sub></td>
  </tr>
  <tr>
    <td width="50%"><img src="assets/screenshots/users.png" alt="The list of users with search, roles, status and an Add user button"><br><sub>Users, with invitations and restore</sub></td>
    <td width="50%"><img src="assets/screenshots/account.png" alt="The account page with profile and password forms"><br><sub>The user's own account</sub></td>
  </tr>
</table>

Built on Laravel 13, PHP 8.4+, [Gentelella 4](https://github.com/ColorlibHQ/gentelella) and Vite. Works with MariaDB, MySQL, PostgreSQL and SQLite.

## Quick start

You need [Docker](https://www.docker.com) with Compose v2, and `make`.

To start your own project, press **Use this template** on [GitHub](https://github.com/Labs64/laravel-boilerplate) and clone the copy instead. Without Docker, `composer create-project labs64/laravel-boilerplate` also works once the package is published; CI tests that install on every change.

```bash
git clone https://github.com/Labs64/laravel-boilerplate.git
cd laravel-boilerplate
make setup
```

This builds the containers, installs everything, creates the database with sample data and runs the tests. Then open <http://localhost> and sign in:

| Account | Email | Password |
| --- | --- | --- |
| Administrator | `admin.laravel@labs64.com` | `admin` |
| User | `demo.laravel@labs64.com` | `demo` |

| Service | Address |
| --- | --- |
| Application | <http://localhost> |
| Mailpit (catches outgoing email) | <http://localhost:8025> |
| phpMyAdmin | <http://localhost:8080> |
| MariaDB | `localhost:3306`, user `root`, password `secret` |

<details>
<summary>Without <code>make</code></summary>

```bash
cp .env.example .env
export HOST_UID=$(id -u) HOST_GID=$(id -g)
docker compose up -d --build --wait
docker compose exec laravel-env composer setup
```

On Linux, if your user ID isn't 1000, keep the `export` line so that new files belong to you.

</details>

<details>
<summary>Without Docker</summary>

You need PHP 8.4+ (with `intl`, `mbstring`, `xml`, `zip`, `curl`, `bcmath` and your database driver), Composer 2, Node.js 22.12+ and a database.

1. Copy `.env.example` to `.env`.
2. Set your database connection. For SQLite, set `DB_CONNECTION=sqlite`, remove the other `DB_*` lines and create an empty `database/database.sqlite`.
3. Set `APP_URL=http://localhost:8080`. Without a local mail server, also set `MAIL_MAILER=log`.
4. Install and start:

```bash
composer setup
composer dev
```

Then open <http://localhost:8080>.

</details>

## Everyday commands

| Docker | Inside the container, or without Docker | What it does |
| --- | --- | --- |
| `make up` / `make down` | | Start (installing the app if needed) or stop the containers. The database is kept |
| `make clean` | | Delete the containers, the database and installed files |
| `make shell` | | Open a shell in the PHP container |
| `make dev` | `npm run dev` | Reload the browser as you edit |
| `make test` | `composer test` | Run the tests |
| `make check` | `composer check` | Code style, static analysis and tests |
| | `composer lint` | Fix code style |
| | `npm run build` | Build assets for production |

`npm run smoke` clicks through a running development installation and fails on serious accessibility findings (axe-core). Run it on your own machine, since it needs Google Chrome. `npm run screenshots` retakes the pictures above in the same way.

## Make it yours

| To change | Edit |
| --- | --- |
| Sidebar and command palette | `config/menu.php` |
| Pages | `routes/web.php`, `resources/views` |
| Styles and scripts | `resources/css`, `resources/js` |
| Interface texts and languages | `lang/`, then list extra languages in `APP_ADDITIONAL_LOCALES` |
| Middleware and error handling | `bootstrap/app.php` |
| The guided tour of a page | `<x-tour>` in the page, see below |

### Add a CRUD screen

```bash
php artisan app:make-feature Product
php artisan migrate
```

This writes the model, migration, factory, controller and tests, and adds the route, the menu entry, the `products.manage` permission, the breadcrumbs and the texts in `lang/en.json`. The screen has one column, `name`: add yours to the migration, the model, the factory and the controller. Administrators see it at once; give other roles the permission under "Permissions". [`RoleController`](app/Http/Controllers/Admin/RoleController.php) is a complete example, and the [Gentelella for Laravel docs](https://github.com/ColorlibHQ/gentelella-laravel/tree/main/docs) list every column and field type.

One limit of that package: CSV exports don't neutralize spreadsheet formulas, so be careful opening exports of user-entered text. The texts of the tables come from `lang/` too (`views.table.*`), so a new language translates them with the rest.

### Sign in as a user

Administrators can open the session of a user from the users list (the eye-and-check button), to see what they see. It never works for another administrator or oneself, asks the sign-in rules, shows a banner with a way back, is read-only, and is recorded in the activity log.

### Activity log

Changes to users, roles (and their permissions) and licence checks by administrators are recorded with who did them: **Activity** in the admin area, for roles with the `activity.view` permission. Entries are removed after `ACTIVITYLOG_RETENTION_DAYS` (365) by `activitylog:clean`, which the scheduler runs daily: run `php artisan schedule:work`, or a cron job with `schedule:run`. Log your own events with `App\Support\Audit::log('area.what', $model, [...])` and add the text under `views.admin.activity.events`. Never put a secret in the properties.

### Give roles permissions

Administrators may do everything. For other roles, tick what they may do in the admin area, under **Permissions**: entering the admin area, managing users, roles, memberships and viewing the logs. A screen of your own asks for a permission of your own:

1. Add it to `config/permissions.php` and its text to `lang/en.json`.
2. Ask for it: `can:products.manage` on a route, `'can' => 'products.manage'` on a menu entry, `@can('products.manage')` in Blade, or `$user->hasPermission('products.manage')` in code.

Nobody changes or deletes an account that holds a permission they lack, or hands out a role that grants one, and only administrators touch administrators or change their own roles, so that managing users cannot be used to gain more access.

### Terms and privacy policy

Off by default. `LEGAL_PAGES=true` publishes `/terms` and `/privacy` from the Markdown in `resources/markdown/legal` and links them in the footers; replace the sample texts first. `LEGAL_ACCEPT_AT_REGISTRATION=true` then adds a box to the registration form that must be ticked, and stores the time in `users.terms_accepted_at`. Sign-ups through a social provider are not asked.

### API

Off by default. With `API_ENABLED=true`, users create tokens on their account page (after giving their password again) and call the JSON API under `/api/v1` with `Authorization: Bearer <token>`:

| Address | Needs |
| --- | --- |
| `GET /api/v1/user` | any token: the token's own user |
| `GET /api/v1/users`, `GET /api/v1/users/{id}` | `admin.access` and `users.manage` |
| `GET /api/v1/roles` | `admin.access` and `roles.manage` |

A token's abilities are permissions from `config/permissions.php`, and a user can only tick the ones they have. Every request checks both again, so taking a permission from a role, deactivating a user or deleting the token stops it at once. `REQUIRE_TWO_FACTOR_FOR_ADMINISTRATORS` applies to the admin abilities too. `API_PRODUCT_MODULE` puts the API behind a NetLicensing licence; `API_RATE_LIMIT` and `API_TOKEN_EXPIRATION` are in `.env.example`. Add endpoints in `routes/api.php` with `token.can:` and an API resource in `app/Http/Resources/V1`.

### Add a guided tour to a page

Put `<x-tour>` in the content of the page. The button that starts it appears in the top bar, and the first and last step are the same on every page:

```blade
<x-tour name="products" :steps="[
    ['element' => '.list-search', 'title' => __('views.tour.products.search.title'), 'description' => __('views.tour.products.search.description')],
]" />
```

`name` is a short lower-case word. It is stored in `users.completed_tours` when the user finishes the tour, and a dot on the button shows a tour they have not finished. Steps whose element is missing are skipped.

### Protect content with a license

Use the `protection` route middleware, or in Blade:

```blade
@protection('YOUR-MODULE-NUMBER')
    Members only.
@endprotection
```

A new installation needs no NetLicensing account: `.env.example` sets `NETLICENSING_DRIVER=fake`, the offline driver described below, which lets everybody in. To ask NetLicensing, set `NETLICENSING_DRIVER=netlicensing`; it is required in production. Connection settings are the other `NETLICENSING_*` values in `.env`. The example file points to a demo product, so replace it with your own. `php artisan app:doctor` names a wrong or missing NetLicensing setting in plain words (`--licensing` also asks the service whether it knows the key, the product and the module).

An example of a feature behind a licence is at `/member/example` (`LicensedExampleController`): copy it, or delete it as the `add-licensed-feature` skill says. The member area (`/membership`) shows the licence, when it ends (with a notice in the last two weeks), a button to check it again, and the plans. Write the plans in `protection.plans` of `config/protection.php`, or leave it empty to read the license templates of the module: that needs an API key whose role may read them. The demo key may not, and the page says so.

The offline driver (`NETLICENSING_DRIVER=fake`) answers from `protection.fake` in `config/protection.php`: `valid`, `invalid`, `expired` or `error` for everybody (`NETLICENSING_FAKE_STATE`) or for single users by e-mail address. It refuses to run in production, and `php artisan app:doctor` fails there while it is set.

On `localhost` the shop has no link back to your application, because NetLicensing doesn't accept local addresses.

## Going to production

All settings live in `.env`, and [`.env.example`](.env.example) explains them. In production, set `APP_ENV=production` and `APP_DEBUG=false`.

Passkeys need HTTPS and the right `APP_URL`: they belong to its host. To make everyone who enters the admin area use two-factor authentication (or sign in with a passkey), set `REQUIRE_TWO_FACTOR_FOR_ADMINISTRATORS=true`.

Behind a reverse proxy or load balancer, such as one that ends HTTPS, set `TRUSTED_PROXIES` to its addresses (or `*` when the application can only be reached through it). Otherwise links use `http` and every visitor shares the proxy's rate limits.

No sample accounts are created there by `php artisan app:setup`. Don't run `db:seed`: it truncates the users and roles tables. Instead, register your account, then make it an administrator:

```bash
php artisan app:make-admin you@example.com
```

## Troubleshooting

| Problem | Fix |
| --- | --- |
| "No application encryption key has been specified" | Run `make up`, or `php artisan key:generate` without Docker |
| A port is already in use | Set `APP_PORT`, `FORWARD_DB_PORT`, `VITE_PORT`, `FORWARD_MAIL_PORT`, `FORWARD_MAILPIT_PORT` or `FORWARD_PMA_PORT` in `.env`. With `APP_PORT`, add the port to `APP_URL` too |
| Database connection refused | The host is `mysql` inside Docker (set for you) and `127.0.0.1` outside |
| "Vite manifest not found" | Run `npm run build`, or keep `npm run dev` running |
| Files owned by the wrong user (Linux) | Rebuild with `make up` |
| You want a clean database | `docker compose down -v`, then `make setup` |
| You need step debugging | `XDEBUG_MODE=debug make up`, with your IDE listening on port 9003 |
| You are not sure the installation is complete | `docker compose exec laravel-env php artisan app:doctor` names what is missing and how to fix it |

For NetLicensing errors, see the [wiki](https://github.com/Labs64/laravel-boilerplate/wiki). The status and credential hints are in `app/Http/Middleware/Protection.php`; `app/Helpers/Protection/NetLicensing.php` explains why a local return address is left out of a shop token.

<details>
<summary><strong>Upgrading from the Laravel 8 version</strong></summary>

Your database can stay: table and migration names are unchanged. Run `php artisan migrate`, then check these:

- In `.env`, rename `CACHE_DRIVER` to `CACHE_STORE`, `MAIL_DRIVER` to `MAIL_MAILER`, `BROADCAST_DRIVER` to `BROADCAST_CONNECTION`, and `AWS_KEY` / `AWS_SECRET` to `AWS_ACCESS_KEY_ID` / `AWS_SECRET_ACCESS_KEY`. Add `LOG_STACK=daily`, which the dashboard log statistics need.
- Kernels, the exception handler and several providers are gone. Use `bootstrap/app.php` and `app/Providers`.
- Laravel Mix became Vite, so replace `mix()` with `@vite`.
- Bootstrap 3, jQuery, Font Awesome and `laravelcollective/html` are gone. Custom views need Gentelella 4 markup.
- Language files moved from `resources/lang` to `lang`.
- The reCAPTCHA rule is `App\Rules\Recaptcha`. The log viewer and breadcrumbs packages changed.
- Deleting users needs `DELETE`; logging out, restoring users and repeating a license check need `POST`.
- Sign-in is processed by [Laravel Fortify](https://laravel.com/docs/13.x/fortify), and `laravel/ui` is gone. Addresses, route names and sign-in rules are unchanged. Run `php artisan migrate`: it adds the two-factor columns to `users` and the `passkeys` table. Custom code that used traits of `laravel/ui` (`AuthenticatesUsers` and others) needs its own code; see `app/Http/Controllers/Auth`.
- Roles can have permissions. Run `php artisan migrate`; existing roles keep what they could do (nothing but the administrator's access), and the admin screens now ask for their permission, so a custom role that had access through the code of the old `BackendPolicy` needs `admin.access`. Your own admin routes should ask for a permission too.
- The license screen moved from `/admin/permissions` to `/admin/membership`, with route names `admin.membership` and `admin.membership.repeat`.
- `to_js()`, `@tojs` and the `ToJs` facade are gone, and so is `window.Laravel`. Use Laravel's `@js` or `Js::from()`.
- `creativeorange/gravatar` is gone, with `gravatar()` and the `Gravatar` facade. Use `$user->getGravatar()`; `config/gravatar.php` still applies.
- The repository classes in `app/Repositories` and `GeneralException` are gone. Use the models.
- The steps of the guided tour are no longer in `admin/layouts/admin.blade.php`. Each page gives its own with `<x-tour>`, and the button shows only on pages that do. Run `php artisan migrate`: `users.completed_tours` remembers finished tours.
- `barryvdh/laravel-ide-helper` is no longer installed. Require it yourself if your editor needs it.
- New passwords need at least eight characters.
- The Docker database moved from `./data` to the `db-data` volume. Export the old data and import it.

</details>

## Contributing

Pull requests are welcome. AI coding agents get their instructions from [AGENTS.md](AGENTS.md). Read [CONTRIBUTE.md](CONTRIBUTE.md) and run `composer check` before sending one. Report bugs and ask questions in [GitHub Issues](https://github.com/Labs64/laravel-boilerplate/issues).

## License

[MIT](LICENSE), by [Labs64](https://www.labs64.com).

## Star history

[![Star History Chart](https://star-history.dera.page/svg?repos=Labs64/laravel-boilerplate&type=Date)](https://star-history.dera.page/#Labs64/laravel-boilerplate&Date)

---

<p align="center">
  <a href="https://labs64.com"><img alt="Labs64.IO" src="https://labs64.io/docs/assets/images/labs64-logo.png" width="110"></a><br>
  <sub>Made by the <a href="https://labs64.com">Labs64</a> team and community.</sub><br>
  <sub>Supported by <a href="https://labs64.io">Labs64.IO Ecosystem</a> · <a href="https://netlicensing.io">NetLicensing</a> · <a href="https://www.labs64.com/guidechimp/">GuideChimp</a></sub>
</p>
