#!/usr/bin/env bash
set -euo pipefail

REPO_DIR="/home/sharpkas/sharpkash"
PUBLIC_HTML="/home/sharpkas/domains/sharpkash.com/public_html"
BACKEND_DIR="$REPO_DIR/afripay/backend"
PHP_BIN=$([ -x /opt/alt/php83/usr/bin/php ] && echo /opt/alt/php83/usr/bin/php || which php)

echo "==> 1. Pulling latest SharpKash code from GitHub..."
cd "$REPO_DIR"
git fetch origin main
git reset --hard origin/main

echo "==> 2. Deploying built React frontend to $PUBLIC_HTML..."
mkdir -p "$PUBLIC_HTML"
rm -rf "$PUBLIC_HTML/assets"
cp -Rf "$REPO_DIR/afripay/frontend/dist/." "$PUBLIC_HTML/"

echo "==> 3. Updating Laravel backend..."
cd "$BACKEND_DIR"
mkdir -p bootstrap/cache storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs storage/app/public
chmod -R 775 storage bootstrap/cache

if [ -f .env ]; then
  sed -i 's|^APP_NAME=.*|APP_NAME=SharpKash|' .env || true
  if grep -q '^CORS_ALLOWED_ORIGINS=' .env; then
    sed -i 's|^CORS_ALLOWED_ORIGINS=.*|CORS_ALLOWED_ORIGINS=https://sharpkash.com,https://www.sharpkash.com|' .env
  else
    echo 'CORS_ALLOWED_ORIGINS=https://sharpkash.com,https://www.sharpkash.com' >> .env
  fi
fi

"$PHP_BIN" artisan migrate --force
"$PHP_BIN" artisan db:seed --class=TelecomProvidersSeeder --force || true
"$PHP_BIN" artisan db:seed --class=BillCategoriesSeeder --force || true
"$PHP_BIN" artisan config:clear
"$PHP_BIN" artisan route:clear
"$PHP_BIN" artisan config:cache
"$PHP_BIN" artisan route:cache

echo "==> SharpKash deployment complete!"
