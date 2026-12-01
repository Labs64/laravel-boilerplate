<p align="center"><img src="https://laravel.com/assets/img/components/logo-laravel.svg"></p>

<p align="center">
<a href="https://github.com/Labs64/laravel-boilerplate/actions/workflows/ci.yml"><img src="https://github.com/Labs64/laravel-boilerplate/actions/workflows/ci.yml/badge.svg" alt="Build Status"></a>
<a href="https://laravel.com"><img src="https://img.shields.io/badge/Laravel-v13-f05340.svg" alt="Laravel Version"></a>
<a href="https://github.com/Labs64/laravel-boilerplate/blob/master/composer.json"><img src="https://img.shields.io/badge/php-%3E%3D%208.4-8892BF.svg" alt="PHP Badge"></a>
<a href="https://packagist.org/packages/labs64/laravel-boilerplate"><img src="https://poser.pugx.org/labs64/laravel-boilerplate/v/stable.svg" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/labs64/laravel-boilerplate"><img src="https://poser.pugx.org/labs64/laravel-boilerplate/d/total.svg" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/labs64/laravel-boilerplate"><img src="https://poser.pugx.org/labs64/laravel-boilerplate/license.svg" alt="License"></a>
</p>

# Laravel Boilerplate Project

_Laravel Boilerplate_ provides a very flexible and extensible way of building your custom Laravel applications.

## Table of Contents

- [Features](#features)
- [System Requirements](#system-requirements)
- [Docker](#docker) :point_left:
- [Building your admin area](#building-your-admin-area)
- [Installation without Docker](#installation-without-docker)
- [Development](#development)
- [Configuration](#configuration)
- [Upgrading from the Laravel 8 version](#upgrading-from-the-laravel-8-version)
- [Troubleshooting](#troubleshooting)
- [How to contribute](#how-to-contribute)
- [Bugs and Feedback](#bugs-and-feedback)
- [License](#license)

## Features
- Laravel 13 on PHP 8.4+
- Administration dashboard with the [Gentelella 4](https://github.com/ColorlibHQ/gentelella) admin theme: responsive, light and dark mode, no Bootstrap or jQuery
- Front-end build with Vite; charts with Apache ECharts
- **Membership plans and Access control management** by [NetLicensing](https://netlicensing.io/?utm_source=Laravel_Boilerplate&utm_medium=github&utm_campaign=laravel_boilerplate&utm_content=readme) :thumbsup:
- **Guided Tour** by [GuideChimp](https://www.labs64.com/guidechimp/) :thumbsup:
- Users and roles, soft deletion and restore, policies protecting the admin area
- Socialite integration (Bitbucket, Facebook, GitHub, Google, LinkedIn, Twitter), with a `SocialLogin` event
- Registration with email confirmation; registration can be switched off; default user role
- Google invisible reCAPTCHA
- MySQL, MariaDB, PostgreSQL and SQLite support
- Google Analytics 4 support
- Automatic error reports by email
- i18n with JSON language files and automatic detection of the visitor's language
- Helper class ```ToJs``` and blade directive ```@tojs``` to pass values to JavaScript
- Helper class ```Meta``` and blade directive ```@meta``` for meta tags and properties
- ```@protection('MODULE')``` blade directive and ```protection``` route middleware
- Gravatar support in the User model, configured in ```config/gravatar.php```
- [Log Viewer](https://github.com/opcodesio/log-viewer) in the admin area and log statistics on the dashboard
- Sidebar menu defined in ```config/menu.php```, with permissions per item, and a command palette (Cmd+K / Ctrl+K)
- CRUD screens with server-side tables, search and CSV export, generated from a model ([Gentelella for Laravel](https://github.com/ColorlibHQ/gentelella-laravel)); role management as an example
- Searchable, sortable user list, breadcrumbs and themed error pages
- Developer tooling: Docker environment, PHPUnit tests, browser smoke test, Laravel Pint, Larastan, GitHub Actions, Dependabot

## System Requirements

With Docker you only need [Docker](https://www.docker.com) with Docker Compose v2 (and optionally `make`).

Without Docker:
- PHP >= 8.4 with the extensions BCMath, Ctype, cURL, DOM, Fileinfo, Intl, JSON, Mbstring, OpenSSL, PDO (plus the driver for your database), Tokenizer, XML, Zip
- Composer 2
- Node.js 22.12 or newer (26 LTS is used in Docker and CI)
- MariaDB 10.11+, MySQL 8.0+, PostgreSQL 14+ or SQLite

## Docker

| Service | Image | Address |
| --- | --- | --- |
| `nginx` | nginx 1.30 | http://localhost |
| `laravel-env` | PHP 8.5 FPM, Composer 2, Node.js 26, Xdebug | |
| `mysql` | MariaDB 12.3 | localhost:3306 (user `root`, password `secret`) |
| `mailpit` (utils) | Mailpit | http://localhost:8025 |
| `phpmyadmin` (utils) | phpMyAdmin 5.2 | http://localhost:8080 |

The project directory is mounted into the containers, so you edit files on your machine. Ports are published on `127.0.0.1` only.

### Quick start

```
git clone https://github.com/Labs64/laravel-boilerplate.git
cd laravel-boilerplate
make setup
```

`make setup` creates `.env`, builds and starts the containers, installs dependencies, creates the database tables with sample data, builds the assets and runs the tests. Then browse to [http://localhost](http://localhost) 🙌

Without `make`:

```
cp .env.example .env
export HOST_UID=$(id -u) HOST_GID=$(id -g)
docker compose -f docker-compose.yml -f docker-compose.utils.yml up -d --build --wait
docker compose exec laravel-env ./dockerfiles/bin/prj-build.sh
```

The sample users are `admin.laravel@labs64.com` / `admin` and `demo.laravel@labs64.com` / `demo`.

### Everyday commands

| Command | What it does |
| --- | --- |
| `make up` / `make down` | Start or stop the containers (the database is kept) |
| `make shell` | Shell in the PHP container (`php artisan`, `composer`, `npm`) |
| `make dev` | Vite dev server with hot reload |
| `make test` | Run the tests |
| `make check` | Code style, static analysis and tests |

- **Ports taken?** Set `APP_PORT`, `FORWARD_DB_PORT`, `VITE_PORT`, `FORWARD_MAIL_PORT`, `FORWARD_MAILPIT_PORT` or `FORWARD_PMA_PORT` in `.env`.
- **Debugging:** `XDEBUG_MODE=debug make up`; Xdebug connects to your IDE on port 9003.
- **Other PHP version:** `PHP_VERSION=8.4 make up`.
- **Reset the database:** `docker compose down -v`, then `make setup`.

## Building your admin area

### A CRUD screen from a model

1. Create the model and its table as usual, then generate the controller. Pass the admin address with `--route`:
    ```
    php artisan make:model Product --migration
    php artisan migrate
    php artisan gentelella:crud Product --route=admin/products
    ```
2. Register the route printed by the command in `routes/web.php`:
    ```php
    Route::gentelella('admin/products', \App\Http\Controllers\Admin\ProductController::class);
    ```
    `config/gentelella.php` puts these routes behind the `admin` middleware group. Do not pass a `middleware` option that drops it.
3. Edit the generated controller: choose columns, fields and validation rules, and remove anything that should not be listed. `app/Http/Controllers/Admin/RoleController.php` is a complete example, including protected records. All column and field types are described in the [package documentation](https://github.com/ColorlibHQ/gentelella-laravel/tree/main/docs).
4. Add a menu entry and, if you like, breadcrumbs in `routes/breadcrumbs.php`.

Notes on the package: the generated screens use its own English texts (translate them in `lang/<locale>.json`); in CSV exports, values that start with `=`, `+`, `-` or `@` are not neutralised, so be careful when opening exports of user-supplied text in a spreadsheet.

### The menu

`config/menu.php` defines the sidebar and the command palette. An item points to a `route` or a `url`, and `can` hides it from users who lack that gate ability.

### Blade components

`<x-stat>`, `<x-field>`, `<x-search>`, `<x-status>`, `<x-icon>` and `<x-recaptcha>` live in `resources/views/components`. The package adds more as `<x-gentelella::card>`, `<x-gentelella::page-header>`, `<x-gentelella::empty-state>` and others.

## Installation without Docker

1. Clone the repository and change into it
    ```
    git clone https://github.com/Labs64/laravel-boilerplate.git
    cd laravel-boilerplate
    ```
2. Copy `.env.example` to `.env` and set your database connection (for SQLite: `DB_CONNECTION=sqlite`, remove the other `DB_*` lines and create `database/database.sqlite`)
    ```
    cp .env.example .env
    ```
3. Install dependencies, generate the application key, create the tables with sample data and build the assets
    ```
    composer setup
    ```
4. Start the web server, queue worker and Vite together, then browse to [http://localhost:8080](http://localhost:8080)
    ```
    composer dev
    ```

## Development

| Command | What it does |
| --- | --- |
| `composer test` | PHPUnit (SQLite in memory by default) |
| `composer test:watch` | Run tests when files change |
| `composer lint` | Fix code style with Laravel Pint |
| `composer analyse` | Static analysis with Larastan |
| `composer check` | Style check, analysis and tests |
| `npm run dev` / `npm run build` | Vite dev server / production assets |
| `npm run smoke` | Click through a running development installation in Google Chrome (`APP_URL` selects the address) |

Where things live:

- `resources/views` – Blade templates; the admin shell is in `admin/layouts` and `admin/sections`
- `resources/css/app.scss` – imports the Gentelella design system, followed by the application styles
- `resources/js` – `admin.js` (sidebar, theme, dialogs, guided tour) and `dashboard.js` (charts)
- `lang/en.json` – all interface texts; add `lang/<locale>.json` and list the locale in `APP_ADDITIONAL_LOCALES`
- `bootstrap/app.php` – middleware and exception handling
- `routes/web.php` – routes

An API is not enabled; `php artisan install:api` adds one with Sanctum.

## Configuration

Everything is configured in `.env`; see the comments in `.env.example`.

**Production:** `php artisan app:setup` creates no sample accounts, and the welcome page lists them only in the local environment (`SHOW_SAMPLE_USERS`). Do not run `php artisan db:seed` there. Register an account, then give it the `administrator` role:
```
php artisan tinker --execute "App\\Models\\Auth\\User\\User::where('email', 'you@example.com')->firstOrFail()->roles()->syncWithoutDetaching(App\\Models\\Auth\\Role\\Role::firstOrCreate(['name' => 'administrator']))"
``` The dashboard log statistics read the daily log files (`LOG_STACK=daily`).

## Upgrading from the Laravel 8 version

Database tables and migration file names are unchanged, so an existing database can be kept: run `php artisan migrate`. Check these when you move your own changes over:

- **`.env`:** `CACHE_DRIVER` is now `CACHE_STORE`, `MAIL_DRIVER` is `MAIL_MAILER`, `BROADCAST_DRIVER` is `BROADCAST_CONNECTION`, and the `AWS_KEY`/`AWS_SECRET` names are `AWS_ACCESS_KEY_ID`/`AWS_SECRET_ACCESS_KEY`. Add `LOG_STACK=daily` and `GOOGLE_ANALYTICS_ID`.
- **Structure:** HTTP and console kernels, the exception handler and several providers are gone; configure them in `bootstrap/app.php` and `app/Providers`.
- **Forms and HTML:** `laravelcollective/html` was removed; use plain Blade.
- **Assets:** Laravel Mix was replaced by Vite; `mix()` calls become `@vite`.
- **Admin theme:** Bootstrap 3, jQuery and Font Awesome are gone. Custom views need Gentelella 4 markup.
- **Packages:** the reCAPTCHA rule is now `App\Rules\Recaptcha`, the log viewer is `opcodesio/log-viewer`, breadcrumbs come from `diglactic/laravel-breadcrumbs`.
- **Deleting users** now requires a `DELETE` request with a CSRF token; **logging out** and **restoring users** require `POST`.
- **Passwords** set from now on need at least eight characters. The password reset form no longer says whether an account exists.
- **Language files** moved from `resources/lang` to `lang`.
- **Docker database:** the data now lives in the `db-data` volume instead of `./data`; export the old database and import it into the new one.

## Troubleshooting

- `PDOException` / "Connection refused": inside Docker the database host is `mysql` (set automatically); on your machine it is `127.0.0.1`.
- "Vite manifest not found": run `npm run build`, or keep `npm run dev` running.
- Files owned by the wrong user on Linux: rebuild with `make up`, which passes your user id to the image.
- See the project [wiki](https://github.com/Labs64/laravel-boilerplate/wiki) for module configuration and NetLicensing troubleshooting, and the [Laravel documentation](https://laravel.com/docs/).

## How to contribute

Fork the repository, read the [CONTRIBUTE](CONTRIBUTE.md) file and make some changes.
Run `composer check`, send a pull request and check the [CI status](https://github.com/Labs64/laravel-boilerplate/actions).
Thanks!

### Contributors and Supporters

Thank you to all the [contributors](https://github.com/Labs64/laravel-boilerplate/graphs/contributors) on this project. Your help is much appreciated!

- [Clever Kids](https://clever-kids.eu?utm_source=Laravel_Boilerplate&utm_medium=github&utm_campaign=laravel_boilerplate&utm_content=readme) team for a great support in project structuring.
- [GuideChimp](https://www.labs64.com/guidechimp/) - A simple, lightweight, clean and small library for creating guided product tours for your web app.
- [PluginPass – WordPress PRO Plugin/Theme Licensing](https://wordpress.org/plugins/pluginpass-pro-plugintheme-licensing/) - Easily control the use and monetize your WordPress plugins and themes
- [@veerajongit](https://github.com/veerajongit) - a package that does the testing automatically every time the code or the test changes
- [@rainerkent](https://github.com/rainerkent) - Update to Laravel 6

## Bugs and Feedback

For bugs, questions and discussions please use the [GitHub Issues](https://github.com/Labs64/laravel-boilerplate/issues).

## License

This boilerplate is open-source software licensed under the [MIT license](LICENSE).

## Star History

[![Star History Chart](https://star-history.dera.page/svg?repos=Labs64/laravel-boilerplate&type=Date)](https://star-history.dera.page/#Labs64/laravel-boilerplate&Date)
