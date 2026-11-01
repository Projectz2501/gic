#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "${BASH_SOURCE[0]}")/.."
umask 077
mkdir -p backups
backup="backups/gic-$(date -u +%Y%m%d-%H%M%S).sql"
docker compose exec -T db sh -c \
    'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" exec mysqldump --user=root --single-transaction --routines --triggers --events --no-tablespaces --set-gtid-purged=OFF "$MYSQL_DATABASE"' \
    > "$backup"
echo "Saved $backup"
echo 'Copy this file to a separate location. Back up user uploads separately.'
