#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "${BASH_SOURCE[0]}")/.."

if [[ "$(id -u)" == 0 ]]; then
    echo 'Run this as your normal WSL/Linux user, without sudo.' >&2
    exit 1
fi
bash scripts/create-env.sh
mkdir -p src
docker compose config --quiet
docker compose build app

if [[ ! -f src/composer.json ]]; then
    if [[ -n "$(find src -mindepth 1 -maxdepth 1 -print -quit)" ]]; then
        echo 'src is not empty and is not an existing Composer project. Nothing was overwritten.' >&2
        exit 1
    fi
    touch .gic-initializing
    docker compose run --rm --no-deps --user www-data app \
        composer create-project --no-install --no-scripts --no-interaction \
        --prefer-dist codeigniter4/appstarter:4.7.5 .
fi

if [[ -f .gic-initializing ]]; then
    docker compose run --rm --no-deps --user www-data app \
        composer require codeigniter4/framework:4.7.5 --no-update --no-interaction
    docker compose run --rm --no-deps --user www-data app \
        composer update --no-interaction --prefer-dist
    cp -R starter/app/. src/app/
    docker compose run --rm --no-deps --user www-data app php /opt/gic/install-assets.php
else
    if [[ ! -f src/composer.lock ]]; then
        echo 'composer.lock is missing. Commit it from the original setup before cloning.' >&2
        exit 1
    fi
    docker compose run --rm --no-deps --user www-data app \
        composer install --no-interaction --prefer-dist
fi

mkdir -p src/writable/{cache,debugbar,logs,session,uploads}
docker compose up -d --wait --wait-timeout 240

# Remember a fresh database so a failed seed can be retried after migrations.
seed_pending=src/writable/.gic-seed-pending
table_count=$(docker compose exec -T db sh -c '
    MYSQL_PWD="$MYSQL_PASSWORD" exec mysql --user="$MYSQL_USER" --database="$MYSQL_DATABASE" \
        --batch --skip-column-names \
        --execute="SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE()"
')
if [[ "$table_count" == 0 ]]; then
    touch "$seed_pending"
fi

docker compose exec -T --user www-data app php spark migrate --all
if [[ -f "$seed_pending" ]]; then
    docker compose exec -T --user www-data app php spark db:seed DemoAdministrators
    rm -f "$seed_pending"
fi
if [[ -f .gic-initializing ]]; then
    rm .gic-initializing
fi
echo 'GIC is ready. Default address: http://localhost:8080/'
echo 'Database check: http://localhost:8080/health'
echo 'If APP_PORT was changed, use the matching address from .env.'
