# Product

<!-- impeccable:product-schema 1 -->

## Platform

web

## Users

Primary: PHP/Laravel developers who clone the boilerplate as a starting point and customize it into their own application. Design and product decisions serve them first.

Secondary surfaces in the shipped app are used by end users of the built application (welcome page, authentication, Home and the areas their roles open, account, membership) and by administrators and staff roles (admin area).

## Product Purpose

Laravel Boilerplate is an open-source starter project by Labs64 that provides a flexible, extensible base for custom Laravel applications, so developers start with common application features already in place.

It is also the first step of the Labs64 developer funnel: teams that use it meet NetLicensing and GuideChimp in a working application, and some go on to buy them. The integrations stay optional, so the project is useful to everyone else.

## Positioning

A Laravel business application foundation: the back office and portal around the application you are building.

Laravel's official starter kits (React, Vue and Svelte with Inertia, and Livewire) scaffold a front end; they answer "how do I start an application?". This project answers the next question: "how do I run one?" — who may sign in, what each role may do, what the administrators see, how the API is exposed and, when it is wanted, how plans and entitlements are sold.

The two are alternatives for different needs, not rivals. This project is deliberately server-rendered Blade, with no SPA to maintain; a team that wants a React or Inertia front end can put it in front of the same back office through the API.

What it offers beyond the official kits:

- a ready administration environment: users with invitations and restore, impersonation, roles and permissions, an audit trail and a log viewer;
- roles that scale: permissions in groups and levels, "who can do what", a comparison of roles and an access review;
- one command that generates an admin screen with its table, form, permission, menu entry and tests;
- an installation doctor, a browser smoke test with accessibility checks and rules enforced by the test suite;
- optional Labs64 capabilities: NetLicensing plans and entitlements, GuideChimp tours.

Users, roles and permissions come first: administrators decide which areas of the application each role may use. Membership plans and license-based access control through Labs64 NetLicensing are a secondary, optional extra.

## Operating Context

- Developers install it with Composer and npm, configure `.env`, run migrations and seeders, then serve it with `php artisan serve` or the Docker Compose environment.
- Seeded sample admin and demo accounts are listed on the welcome page.
- Surfaces: welcome page, authentication (login, registration, password reset, verification), Home, the areas of the application (announcements is the example), account page with the user's plan, membership page, and the admin area (dashboard, announcements, users, user restore, roles, permissions, membership, activity, log viewer).
- Every signed-in user lands on Home: their areas, their plan, the security of their account and the latest announcements. Administrators land on the dashboard, whose widgets follow the viewer's permissions.
- Contributions arrive as GitHub pull requests; bugs and questions go to GitHub Issues.

## Capabilities and Constraints

- Accounts: users change their name, password and linked providers, turn on two-factor authentication and passkeys, sign out other devices and delete their account; administrators invite new users.
- Areas: an area is a workspace entry opened by a permission; administrators tick it on the role's page, where permissions are grouped with levels; the Permissions screen answers who can do what, compares roles and reviews access. Any administration permission lets a role into the admin area, where it sees only the screens its permissions open; `admin.access` opens the dashboard.
- Licensing terms: users buy or extend a plan in the NetLicensing Shop; NetLicensing validates it. Use these words in the interface and docs.
- Admin screens: users, roles (built on the CRUD engine of `colorlibhq/gentelella-laravel`), membership, logs. The sidebar and command palette come from `config/menu.php`.
- Stack: Laravel 13, PHP >= 8.4, Blade, Vite, Gentelella 4 (vanilla JavaScript and SCSS, no Bootstrap or jQuery), Apache ECharts; MariaDB, MySQL, PostgreSQL and SQLite support.
- The front-end stack and admin theme are not binding: they may be changed or replaced.
- NetLicensing and GuideChimp integrations, and their Labs64 attribution, must be preserved. Attribution is a quiet "Supported by" line in the footers (Labs64.IO Ecosystem, NetLicensing, GuideChimp), not navigation entries.
- All UI copy stays translatable through `__()` and the JSON language resources. Only English resources ship today; additional locales are configurable.
- Registration, activation email, default role and captcha behavior are configurable.

## Brand Commitments

- Name: Laravel Boilerplate, by Labs64.
- Labs64.IO Ecosystem, Labs64 NetLicensing and GuideChimp attribution and links remain.
- MIT license.

## Distribution

- Packagist (`composer create-project`) and the GitHub template repository are the ways in. A stable Packagist release is also what lets `laravel new --using=labs64/laravel-boilerplate` work.

## How We Measure

Stars show discovery, not installations. Track unique visitors, forks that receive commits, clone and download activity, Packagist installs, external contributors, issues and discussions, downstream projects, and referrals to NetLicensing and GuideChimp.

## Evidence on Hand

- `README.md`: feature list, installation and Docker instructions, contributors and supporters.
- No testimonials, case studies, benchmarks or pricing are recorded; do not invent them. Older third-party assessments describe Laravel 7, Bootstrap 3 and Laravel Mix; the project has since moved to Laravel 13, PHP 8.4+, Vite and Gentelella 4, so do not repeat those claims.

## Product Principles

1. Serve the developer who will change it: favor clear, conventional, easily removable or replaceable parts.
2. Work out of the box: common flows (auth, admin, user management) are usable right after installation.
3. Keep the Labs64 integrations as working, visible demonstrations of licensing and onboarding.
4. Stay translatable: no new user-facing copy outside the i18n layer.
5. Modernizing the front end is allowed when it preserves function, integrations and i18n.

## Accessibility & Inclusion

No product-specific accessibility standard has been decided.
