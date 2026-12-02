---
name: add-crud-screen
description: Add an admin CRUD screen to this Laravel Boilerplate app — model, migration, table, form, routes, menu entry, translations and tests.
---

# Add a CRUD screen

The engine is `colorlibhq/gentelella-laravel`; `app/Http/Controllers/Admin/AnnouncementController.php`
is the worked example. The controller is the whole screen: table, form and validation
live in `setup()`, and `resources/views/vendor/gentelella/page.blade.php` renders it.

`php artisan app:make-feature Product` does steps 1 to 6 with one `name` column
(the CI job `generator` keeps its output passing `composer check`). Use it, then
add the columns and go on at step 7. The steps below are what it does, for a
screen it does not fit.

1. **Model, table, factory**

   ```bash
   docker compose exec laravel-env php artisan make:model Product -mf
   ```

   Fill `$fillable`, write the columns in the new migration and a factory. Existing
   installations upgrade in place: never edit a migration that has been released.

2. **Controller**

   ```bash
   docker compose exec laravel-env php artisan gentelella:crud Product
   ```

   Then read `AnnouncementController` and follow it: `->model()`, `->route()`, `->entity()`
   (two translated words), `->columns()` (mark text `searchable`), `->fields()` with
   `rules` (the closure receives the record on edit, `null` on create) and `->query()`.
   Delete the generated `destroy()` if the default is enough.

3. **Routes** — in `routes/web.php`, beside the roles line:

   ```php
   Route::gentelella('admin/products', ProductController::class, ['except' => ['show', 'reorder', 'saveReorder']]);
   ```

   `config/gentelella.php` already puts these routes behind `web`, `admin` and the
   MariaDB/MySQL table search. Do not add middleware of your own here. The screen
   asks for its own permission, which `ConventionsTest` checks: add `'products.manage' => 'permissions.products.manage'`
   to the `list` in `config/permissions.php` and `'products' => ['permissions' => ['products.manage' => 'manage']]`
   to its `groups`, the texts `permissions.products.manage` and `permissions.groups.products` to `lang/en.json`, and as in `AnnouncementController`

   ```php
   public function __construct()
   {
       parent::__construct();

       $this->middleware('can:products.manage');
   }
   ```

   Administrators have every permission; other roles get it in the admin area, under "Permissions".

4. **Menu and breadcrumbs** — an item in `config/menu.php` (`label`, `icon` from
   `resources/views/components/icon.blade.php`, `'route' => 'admin.products.index'`, `'can' => 'products.manage'`, `'active' => ['admin.products.*']`)
   and the `admin.roles.*` block copied in `routes/breadcrumbs.php`.

5. **Interface texts** — add `views.admin.products.*` to `lang/en.json`: `title`,
   `singular`, `plural`, one per column and field, `create`, `edit`.
   `TranslationsTest` fails on a missing literal key.

6. **Tests** — copy `tests/Feature/RolesTest.php`: list, search, create, edit, delete,
   validation, that a plain user is refused (`assertForbidden()`) and that a user whose role has the permission (`createUserWithPermissions(['admin.access', 'products.manage'])`) gets in.

7. **Checks**

   ```bash
   docker compose exec laravel-env composer check
   docker compose exec laravel-env npm run build
   npm run smoke   # when the screen has a table or form worth clicking
   ```
