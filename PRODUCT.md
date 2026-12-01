# Product

<!-- impeccable:product-schema 1 -->

## Platform

web

## Users

Primary: PHP/Laravel developers who clone the boilerplate as a starting point and customize it into their own application. Design and product decisions serve them first.

Secondary surfaces in the shipped app are used by administrators (admin area) and by end users of the built application (welcome page, authentication, member area).

## Product Purpose

Laravel Boilerplate is an open-source starter project by Labs64 that provides a flexible, extensible base for custom Laravel applications, so developers start with common application features already in place.

## Positioning

A Laravel starter that combines:

- membership plans and license-based access control through Labs64 NetLicensing;
- a ready admin area and authentication (users and roles, social login, email confirmation, reCAPTCHA);
- a structure that is easy to extend (Meta and ToJs helpers, i18n, Docker local development);
- guided product tours through GuideChimp.

## Operating Context

- Developers install it with Composer and npm, configure `.env`, run migrations and seeders, then serve it with `php artisan serve` or the Docker Compose environment.
- Seeded sample admin and demo accounts are listed on the welcome page.
- Surfaces: welcome page, authentication (login, registration, password reset, verification), admin area (dashboard, users, user restore, permissions, log viewer), and the membership page protected by NetLicensing.
- Contributions arrive as GitHub pull requests; bugs and questions go to GitHub Issues.

## Capabilities and Constraints

- Existing stack: Laravel 8, PHP >= 7.4, Blade, Laravel Mix, Bootstrap 3, the Gentelella admin theme, Font Awesome 4; MySQL, SQLite and PostgreSQL support.
- The front-end stack and admin theme are not binding: they may be modernized or replaced.
- NetLicensing and GuideChimp integrations, and their Labs64 attribution, must be preserved.
- All UI copy stays translatable through `__()` and the JSON language resources. Only English resources ship today; additional locales are configurable.
- Registration, activation email, default role and captcha behavior are configurable.

## Brand Commitments

- Name: Laravel Boilerplate, by Labs64.
- Labs64 NetLicensing and GuideChimp attribution and links remain.
- MIT license.

## Evidence on Hand

- `README.md`: feature list, installation and Docker instructions, contributors and supporters.
- `dockerfiles/img/laravel-boilerplate-docker.png` and `.svg`: Docker environment diagram.
- `public/svg/`: 403, 404, 500 and 503 illustrations.
- The README's theme preview image shows the upstream Gentelella theme, hosted externally; it is not a screenshot of this project.
- No testimonials, case studies, benchmarks or pricing are recorded; do not invent them.

## Product Principles

1. Serve the developer who will change it: favor clear, conventional, easily removable or replaceable parts.
2. Work out of the box: common flows (auth, admin, user management) are usable right after installation.
3. Keep the Labs64 integrations as working, visible demonstrations of licensing and onboarding.
4. Stay translatable: no new user-facing copy outside the i18n layer.
5. Modernizing the front end is allowed when it preserves function, integrations and i18n.

## Accessibility & Inclusion

No product-specific accessibility standard has been decided.
