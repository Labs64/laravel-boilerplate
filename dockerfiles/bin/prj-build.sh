#!/bin/bash
# Installs and builds the project inside the "laravel-env" container.
# Safe to run again: existing .env, application key and data are kept.
set -euo pipefail

# Install PHP dependencies, create .env, key, database tables and sample data, build assets
composer setup

# Run the tests
composer test
