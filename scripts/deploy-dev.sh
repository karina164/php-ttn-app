#!/usr/bin/env bash
# Build a flat wwwroot zip for Azure (index.php at root — no document root hack needed).
set -euo pipefail

APP_NAME="${1:-php-ttn-app-dev}"
RG="${2:-rg-php-ttn-app}"
ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
BUILD="$ROOT/build/azure-wwwroot"

rm -rf "$BUILD" deploy.zip
mkdir -p "$BUILD"

cp -r "$ROOT/public/." "$BUILD/"
cp -r "$ROOT/src" "$BUILD/"
cp "$ROOT/composer.json" "$BUILD/"

cd "$BUILD"
zip -r "$ROOT/deploy.zip" . -x "*.git*"

echo "==> Removing WEBSITE_DOCUMENT_ROOT (flat deploy uses wwwroot root)"
az webapp config appsettings delete \
  --resource-group "$RG" \
  --name "$APP_NAME" \
  --setting-names WEBSITE_DOCUMENT_ROOT \
  --output none 2>/dev/null || true

echo "==> Deploying (clean removes hostingstart.html)"
az webapp deploy \
  --resource-group "$RG" \
  --name "$APP_NAME" \
  --src-path "$ROOT/deploy.zip" \
  --type zip \
  --clean true \
  --restart true

echo "==> Done: $APP_NAME"
echo "    Test /health.php → healthy"
