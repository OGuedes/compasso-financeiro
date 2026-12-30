#!/bin/sh
# Restaura um backup (T-106). APAGA o banco e os comprovantes atuais.
# Uso: ./deploy/restore.sh backups/db_AAAA-MM-DD_HHMM.dump backups/arquivos_AAAA-MM-DD_HHMM.tar.gz
set -eu
cd "$(dirname "$0")/.."
[ $# -eq 2 ] || { echo "Uso: $0 <db_*.dump> <arquivos_*.tar.gz>"; exit 1; }
COMPOSE="docker compose -f docker-compose.prod.yml --env-file .env.production"
. ./.env.production

printf "Isto substitui o banco e os comprovantes atuais pelos do backup. Digite RESTAURAR: "
read -r ok
[ "$ok" = "RESTAURAR" ] || { echo "Nada foi alterado."; exit 1; }

$COMPOSE stop scheduler queue
$COMPOSE exec -T postgres pg_restore -U "${DB_USERNAME:-compasso}" -d "${DB_DATABASE:-compasso}" --clean --if-exists --no-owner < "$1"
$COMPOSE exec -T api sh -c 'rm -rf /var/www/html/storage/app/* && tar -xzf - -C /var/www/html/storage' < "$2"
$COMPOSE start scheduler queue
echo "Restaurado. Confira o app."
