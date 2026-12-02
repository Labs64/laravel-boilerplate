# Product

<!-- impeccable:product-schema 1 -->

## Platform

web

## Users

Primary: PHP/Laravel developers who clone the boilerplate as a starting point and customize it into their own application. Design and product decisions serve them first.

Secondary surfaces in the shipped app are used by end users of the built application (welcome page, authentication, Home and the areas their roles open, account, membership) and by administrators and staff roles (admin area).

## Product Purpose

Laravel Boilerplate is an open-source starter project by Labs64 that provides a flexible, extensible base for custom Laravel applications, so developers start with common application features already in place.

## Positioning

A Laravel starter for the applications you build and their portal. It combines:

- a ready portal: authentication (social login, email confirmation, reCAPTCHA), an account page and an admin area (users with invitations and restore, roles), with guided tours through GuideChimp as part of the interface;
- a structure that is easy to extend (Meta helper, CRUD screens, i18n, Docker local development).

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

## Evidence on Hand

- `README.md`: feature list, installation and Docker instructions, contributors and supporters.
- No testimonials, case studies, benchmarks or pricing are recorded; do not invent them.

## Product Principles

1. Serve the developer who will change it: favor clear, conventional, easily removable or replaceable parts.
2. Work out of the box: common flows (auth, admin, user management) are usable right after installation.
3. Keep the Labs64 integrations as working, visible demonstrations of licensing and onboarding.
4. Stay translatable: no new user-facing copy outside the i18n layer.
5. Modernizing the front end is allowed when it preserves function, integrations and i18n.

## Accessibility & Inclusion

No product-specific accessibility standard has been decided.
