#!/bin/sh
# Backup diário (T-106): banco + comprovantes, guardando os últimos 14 dias.
# No servidor, agende no cron do usuário (crontab -e):
#   30 2 * * * cd /opt/compasso && ./deploy/backup.sh >> backups/backup.log 2>&1
# Copie a pasta backups/ para fora do servidor (outro provedor, Drive etc.): backup no mesmo disco não salva de pane no servidor.
set -eu
cd "$(dirname "$0")/.."
COMPOSE="docker compose -f docker-compose.prod.yml --env-file .env.production"
STAMP=$(date +%Y-%m-%d_%H%M)
DIR=backups
mkdir -p "$DIR"

. ./.env.production
$COMPOSE exec -T postgres pg_dump -U "${DB_USERNAME:-compasso}" -d "${DB_DATABASE:-compasso}" --format=custom > "$DIR/db_$STAMP.dump"
$COMPOSE exec -T api tar -czf - -C /var/www/html/storage app > "$DIR/arquivos_$STAMP.tar.gz"

# Confere que o dump abre antes de apagar os antigos.
$COMPOSE exec -T postgres pg_restore --list < "$DIR/db_$STAMP.dump" > /dev/null
find "$DIR" -name 'db_*.dump' -mtime +14 -delete
find "$DIR" -name 'arquivos_*.tar.gz' -mtime +14 -delete
echo "$(date -Iseconds) backup ok: db_$STAMP.dump, arquivos_$STAMP.tar.gz"
