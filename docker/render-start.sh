#!/usr/bin/env bash
set -euo pipefail

cd /var/www/html

if [ -n "${RENDER_EXTERNAL_URL:-}" ] && [ -z "${APP_URL:-}" ]; then
  export APP_URL="${RENDER_EXTERNAL_URL}"
fi

mkdir -p storage/app/public storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache

php artisan optimize:clear --no-interaction
php artisan storage:link --no-interaction || true
php artisan migrate --force --no-interaction
php artisan db:seed --class=AdminUserSeeder --force --no-interaction
php artisan config:cache --no-interaction
php artisan route:cache --no-interaction
php artisan event:cache --no-interaction

exec apache2-foreground
