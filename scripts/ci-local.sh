#!/bin/sh
# Runs the CI jobs that "composer check" does not, on a clean copy of the working tree:
# no .env, no database, no built assets, no caches. Called by "make ci" in the laravel-env container.
#
#   1. Install from scratch, before any database exists (composer runs package:discover).
#   2. The test suite with only the settings of .env.example and phpunit.xml.
#   3. The CRUD generator job: generate a screen, then run every check.
set -eu

SOURCE=$(pwd)
WORK=$(mktemp -d /tmp/ci-local.XXXXXX)
trap 'rm -rf "$WORK"' EXIT

step() { printf '\n\033[1;34m== %s\033[0m\n' "$1"; }

# Committed and new files, as they are now; ignored files (.env, vendor, public/build) stay behind.
copy() {
    mkdir -p "$1"
    git -c safe.directory='*' -C "$SOURCE" ls-files -z --cached --others --exclude-standard \
        | (cd "$SOURCE" && xargs -0 sh -c 'for f; do [ -e "$f" ] && printf "%s\0" "$f"; done' _) \
        | tar -C "$SOURCE" --null -T - -cf - | tar -C "$1" -xf -
}

step 'Clean copy of the working tree'
copy "$WORK/app"
cd "$WORK/app"

# docker-compose.yml points the container at its database and mail server; CI has neither.
unset DB_HOST DB_PORT MAIL_HOST MAIL_PORT

step 'Install without a database (CI: every job)'
cp .env.example .env
DB_CONNECTION=sqlite DB_DATABASE="$WORK/missing.sqlite" \
    composer install --no-interaction --no-progress --quiet
php artisan key:generate --force --no-interaction

step 'Tests with the settings of .env.example and phpunit.xml (CI: tests, sqlite)'
composer test

step 'Generated CRUD screen passes the checks (CI: generator)'
php artisan app:make-feature Product --no-interaction
composer check

step 'All CI-only checks passed'
