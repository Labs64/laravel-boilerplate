#!/bin/bash
# Removes everything that prj-build.sh produces. Dependency lock files are kept.
# The database lives in a Docker volume; remove it with: docker compose down -v
set -euo pipefail

cd "$(dirname "$0")/../.."

rm -rf node_modules/ vendor/ public/build/ public/vendor/ public/hot
rm -f bootstrap/cache/*.php
find storage/framework storage/logs -type f ! -name '.git*' -delete
