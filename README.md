# Laravel Boilerplate

[![CI](https://github.com/Labs64/laravel-boilerplate/actions/workflows/ci.yml/badge.svg)](https://github.com/Labs64/laravel-boilerplate/actions/workflows/ci.yml)
[![Laravel 13](https://img.shields.io/badge/Laravel-13-f05340.svg)](https://laravel.com)
[![PHP 8.4+](https://img.shields.io/badge/PHP-8.4%2B-8892BF.svg)](composer.json)
[![Latest Stable Version](https://poser.pugx.org/labs64/laravel-boilerplate/v/stable.svg)](https://packagist.org/packages/labs64/laravel-boilerplate)
[![Total Downloads](https://poser.pugx.org/labs64/laravel-boilerplate/d/total.svg)](https://packagist.org/packages/labs64/laravel-boilerplate)
[![License](https://poser.pugx.org/labs64/laravel-boilerplate/license.svg)](https://packagist.org/packages/labs64/laravel-boilerplate)

A Laravel 13 starter with the parts every application needs already built, tested and secured: sign-in, accounts, an admin area, roles and permissions, and an API. You start with the features that make your app yours.

Laravel's official starter kits scaffold a front end. This is the back office and portal around it: who may sign in, what each role may do, what administrators see, and how the API is exposed — server-rendered Blade, with no SPA to maintain. Membership plans and guided tours are there when you want them, and stay out of the way when you don't.

<p align="center"><img src="assets/laravel-boilerplate-hero.svg" alt="Laravel Boilerplate: a stack of ready layers (Docker environment, Laravel 13, accounts, admin area, licensing and tours) with your idea going on top." width="880"></p>

<p align="center"><code>make setup</code>, sign in, build.</p>

## Why this boilerplate

- **It runs at once.** One command starts it in Docker with sample accounts, a mail catcher and a database browser. No accounts or API keys needed.
- **It is secure, and stays secure.** Every admin screen asks for its permission, every way of signing in follows the same rules, and nobody can hand out more than they have. Tests fail when a change breaks one of these rules.
- **It grows with you.** One command generates an admin screen with its table, form, permission, menu entry and tests.
- **AI coding agents know their way around.** [AGENTS.md](AGENTS.md) holds the map and the rules, project skills cover the jobs that repeat, and [Laravel Boost](https://laravel.com/docs/13.x/boost) adds Laravel's own guidance.

## What you get

| | |
| --- | --- |
| **Home and areas** | Every user lands on a home page with the areas their role opens, their account setup, their plan and the latest announcements |
| **Accounts** | Registration with email confirmation, password reset, social login, two-factor authentication, passkeys, an account page with devices and deletion |
| **Admin area** | A dashboard of what needs attention, users with invitations and restore, roles and permissions, sign in as a user, activity log, log viewer, command palette (Cmd+K / Ctrl+K) |
| **Admin screens** | Generated from a model, with server-side tables, search and CSV export |
| **API** | JSON under `/api/v1`, with tokens limited to the permissions their user ticks |
| **Licensing** (optional) | Membership plans and features sold in the NetLicensing Shop and checked by [Labs64 NetLicensing](https://netlicensing.io/?utm_source=Laravel_Boilerplate&utm_medium=github&utm_campaign=laravel_boilerplate&utm_content=readme); off in a new installation, offline until you connect it |
| **Also** | [GuideChimp](https://www.labs64.com/guidechimp/) guided tours, terms and privacy pages, translations, dark mode, an installation doctor, a browser test with accessibility checks, GitHub Actions |

<table>
  <tr>
    <td width="50%"><img src="assets/screenshots/sign-in.png" alt="The sign-in page with passkey sign-in, a link to register and to reset a password"><br><sub>Sign-in, registration and password reset</sub></td>
    <td width="50%"><img src="assets/screenshots/users.png" alt="The list of users with search, roles, status, current and deleted users, and an Add user button"><br><sub>Users, with invitations and restore</sub></td>
  </tr>
  <tr>
    <td width="50%"><img src="assets/screenshots/dashboard.png" alt="The admin dashboard: quick actions, what needs attention, users, active plans, two-factor adoption, the newest users and the latest activity"><br><sub>Admin dashboard</sub></td>
    <td width="50%"><img src="assets/screenshots/account.png" alt="The account page with a summary of the account, its protection level, the profile form and the plan"><br><sub>The user's own account</sub></td>
  </tr>
  <tr>
    <td width="50%"><img src="assets/screenshots/role.png" alt="A role's page with its permissions in groups, level pickers, a search and the people who have the role"><br><sub>Roles: permissions in groups</sub></td>
    <td width="50%"><img src="assets/screenshots/permissions.png" alt="Who can do what: each permission with the roles that grant it"><br><sub>Who can do what</sub></td>
  </tr>
</table>

Built on Laravel 13, PHP 8.4+, [Gentelella 4](https://github.com/ColorlibHQ/gentelella) and Vite. Works with MariaDB, MySQL, PostgreSQL and SQLite.

## Sell access: a subscription product

If your application is a paid product, you don't have to build billing and plan logic yourself. Connect [NetLicensing](https://netlicensing.io/?utm_source=Laravel_Boilerplate&utm_medium=github&utm_campaign=laravel_boilerplate&utm_content=readme) and you set up and manage your memberships and plans in its web interface, not in your code. You create a plan, decide what it includes, and the application follows.

<p align="center"><img src="assets/laravel-boilerplate-plans.svg" alt="Diagram in four steps: you define plans and features in NetLicensing, users buy or change a plan in the NetLicensing Shop, your application asks NetLicensing and opens only what the plan includes, and later renewals, upgrades, downgrades and expiry are picked up by the next check." width="880"></p>

The **Pricing Table** model is the easiest way to do it. You define each plan's features in one place, as an on/off switch or as a quota (five projects, say), and the application reads them. What you can build:

- **Free, Basic and Premium plans.** Users see their plan on Home, on their account page and on the membership page.
- **Subscription-based access.** A role gets a feature only while its plan is valid. Administrators (`protection.except_roles`) always pass.
- **Feature-level entitlements.** One permission can depend on one plan feature, for example `'reports.view' => ['protection.pricing.product_module_number', 'REPORTS']` in `config/permissions.php`.
- **Paid upgrades and downgrades.** Users buy, extend or change a plan in the NetLicensing Shop and come back to the application, where the new plan counts at once.
- **Subscription lifecycle.** Expiry and renewal are checked against NetLicensing, so an expired plan loses access without extra code. A failed check blocks access.

Licensing is off in a new installation and runs offline (`NETLICENSING_DRIVER=fake`) until you connect it. The [NetLicensing Setup guide](https://github.com/Labs64/laravel-boilerplate/wiki/NetLicensing-Setup) walks you through it, and the `add-licensed-feature` skill puts a route or a page behind a plan.

## Quick start

You need [Docker](https://www.docker.com) with Compose v2, and `make`. Press **Use this template** on GitHub and clone your copy, or try it straight away:

```bash
git clone https://github.com/Labs64/laravel-boilerplate.git
cd laravel-boilerplate
make setup
```

Open <http://localhost> and pick a sample account on the sign-in page:

| Account | Email | Password |
| --- | --- | --- |
| Administrator | `admin.laravel@local.local` | `admin` |
| Manager (users and announcements, not roles) | `manager.laravel@local.local` | `manager` |
| Member (Home and the areas) | `demo.laravel@local.local` | `demo` |

Mail the application sends lands in Mailpit at <http://localhost:8025>. Without Docker, or with `composer create-project labs64/laravel-boilerplate`: see [Getting started](https://github.com/Labs64/laravel-boilerplate/wiki/Getting-started). Something wrong? `docker compose exec laravel-env php artisan app:doctor` says what and how to fix it.

## Build your first screen

```bash
make shell
php artisan app:make-feature Product
php artisan migrate
```

**Products** is now in the sidebar at <http://localhost/admin/products>, with a searchable list, CSV export, forms and tests. Add your columns, then run `make check`. [Admin screens](https://github.com/Labs64/laravel-boilerplate/wiki/Admin-screens) lists what the command writes and how to make it yours.

## Everyday commands

| Command | What it does |
| --- | --- |
| `make up` / `make down` | Start or stop the containers. The database is kept |
| `make shell` | A shell in the PHP container |
| `make dev` | Reload the browser as you edit |
| `make check` | Code style, static analysis and tests |
| `make ci` | Before pushing: the CI jobs `make check` skips, on a clean copy |
| `npm run smoke` | Click through the running app; fails on JavaScript errors and accessibility findings (needs Chrome) |
| `make clean` | Delete the containers, **the database** and installed files |

## Where things are

| To change | Edit |
| --- | --- |
| Pages | `routes/web.php`, `resources/views` |
| Sidebar and command palette | `config/menu.php` |
| Who may do what | `config/permissions.php`, then each role's page under **Roles** |
| The API | `routes/api.php`, `app/Http/Controllers/Api/V1` |
| Styles and scripts | `resources/css`, `resources/js` |
| Texts and languages | `lang/` |
| Settings | `.env`; [`.env.example`](.env.example) explains each one |

[AGENTS.md](AGENTS.md) has the complete map, and the rules to keep when you change things.

## Security

These rules hold out of the box, and tests fail when a change breaks one:

- Every admin screen is in the `admin` middleware group and asks for its own permission.
- Every way of signing in (password, passkey, social login, confirmation and reset links, API tokens) follows the same rules, and a link or a provider never replaces a second factor.
- Nobody gives a role, an account or a token more than they have themselves, and only administrators touch administrators.
- Password reset and the confirmation mail answer the same whether or not an account exists.
- Changing a password ends the other sessions, and a deactivated user is signed out everywhere.
- Forms that change data have CSRF protection, Blade escapes its output, and scripts write text, not HTML.

Found a vulnerability? See [SECURITY.md](SECURITY.md).

## Documentation

The [wiki](https://github.com/Labs64/laravel-boilerplate/wiki) covers the rest:

- **Start:** [Getting started](https://github.com/Labs64/laravel-boilerplate/wiki/Getting-started), [Admin screens](https://github.com/Labs64/laravel-boilerplate/wiki/Admin-screens)
- **Build on it:** [Areas and Home](https://github.com/Labs64/laravel-boilerplate/wiki/Areas-and-Home), [Accounts and sign-in](https://github.com/Labs64/laravel-boilerplate/wiki/Accounts-and-sign-in), [Roles and permissions](https://github.com/Labs64/laravel-boilerplate/wiki/Roles-and-permissions), [API](https://github.com/Labs64/laravel-boilerplate/wiki/API), [Guided tours](https://github.com/Labs64/laravel-boilerplate/wiki/Guided-tours), [NetLicensing Setup](https://github.com/Labs64/laravel-boilerplate/wiki/NetLicensing-Setup)
- **Run it:** [Going to production](https://github.com/Labs64/laravel-boilerplate/wiki/Going-to-production), [Upgrading](https://github.com/Labs64/laravel-boilerplate/wiki/Upgrading), [Troubleshooting](https://github.com/Labs64/laravel-boilerplate/wiki/Troubleshooting)

## Contributing

Pull requests are welcome: read [CONTRIBUTE.md](CONTRIBUTE.md) and run `make check` first. Report bugs and ask questions in [GitHub Issues](https://github.com/Labs64/laravel-boilerplate/issues).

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
