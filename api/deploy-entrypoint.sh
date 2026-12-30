#!/bin/sh
# Produção (T-106): monta os caches com o .env do servidor; só o serviço "api" migra o banco.
set -e
php artisan config:cache
php artisan route:cache
php artisan event:cache
if [ "${RUN_MIGRATIONS:-false}" = "true" ]; then
  php artisan migrate --force
  php artisan db:seed --class=FiscalConfigSeeder --force
fi
exec "$@"
