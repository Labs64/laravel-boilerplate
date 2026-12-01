---
name: add-setting
description: Add a configuration value or feature switch to this Laravel Boilerplate app, with its environment variable documented and both states tested.
---

# Add a setting

`config` and `.env` are the single source of truth. There is no database settings
screen and none is wanted, so every switch is a config value.

1. **Read it in `config/` only.** A new area is `config/feature.php`; a value that
   belongs to an existing area goes into that file (`config/auth.php` holds
   registration and social login, `config/protection.php` the optional licensing).
   ```php
   'enabled' => (bool) env('FEATURE_X', false),
   ```
   `env()` anywhere outside `config` fails `ConventionsTest`.

2. **Document it** in `.env.example`, next to the settings it belongs with, as a
   commented line. A setting nobody can discover does not exist.

3. **Use `config('feature.enabled')`** where it is read, never `env()`.

4. **Test both states.** Put the default in `phpunit.xml` like the other test
   settings, then switch it inside a test with `config(['feature.enabled' => true])`
   and assert what changes — including that the switched-off state is the safe one.

5. **Say it in the README** when the setting changes something a user sees, and in
   `AGENTS.md` when it changes how the code is written.

6. **Check**

   ```bash
   docker compose exec laravel-env composer check
   ```
