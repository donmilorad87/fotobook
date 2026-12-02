#!/usr/bin/env bash
# Builds the production bundle that scripts/deploy.sh uploads:
#   - the files of web/ tracked by git at HEAD (never .env, uploads, logs, vendor/ or node_modules/)
#   - production composer dependencies (no dev packages)
#   - the Vite build (public/build); node_modules is removed again afterwards
#   - deploy/root.htaccess as the bundle's .htaccess (serves the app from public/)
# Needs php (same version as production), composer, node and npm on PATH.
# Usage: scripts/build-release.sh [output-dir]   (default: release)
# Env:   VITE_GOOGLE_API_KEY — compiled into the JavaScript; without it gallery images do not load.
set -euo pipefail
cd "$(dirname "$0")/.."

out="${1:-release}"
[[ "$out" != /* && "$out" != *..* && -n "$out" ]] || { echo "Output dir must be a relative path without '..' (got: $out)" >&2; exit 1; }
[[ -n "${VITE_GOOGLE_API_KEY:-}" ]] \
	|| echo "::warning title=VITE_GOOGLE_API_KEY is empty::Gallery images will not load from Google Drive in this build"

rm -rf "$out"
mkdir -p "$out"
git archive --format=tar HEAD web | tar -x -C "$out" --strip-components=1
cp deploy/root.htaccess "$out/.htaccess"

# --no-scripts: package discovery needs a booted app; deploy.sh runs it on the server after the upload.
# pre-autoload-dump then removes every Google API client except the ones listed in composer.json
# (extra.google/apiclient-services): ~180 MB and ~30,000 files that would otherwise be uploaded.
(cd "$out" \
	&& composer install --no-dev --no-autoloader --no-interaction --no-progress --no-scripts \
	&& composer run-script pre-autoload-dump --no-interaction \
	&& composer dump-autoload --no-dev --optimize --no-scripts --no-interaction)
(cd "$out" && npm ci --no-audit --no-fund && npm run build && rm -rf node_modules)

for required in artisan .htaccess public/index.php public/.htaccess public/build/manifest.json vendor/autoload.php \
	vendor/google/apiclient-services/src/Drive.php; do
	[[ -f "$out/$required" ]] || { echo "Release bundle is incomplete: $required is missing" >&2; exit 1; }
done
[[ ! -e "$out/.env" ]] || { echo "Release bundle must not contain .env" >&2; exit 1; }

files=$(find "$out" -type f | wc -l)
echo "Release bundle ready in $out/: $files files, $(du -sh "$out" | cut -f1)"
