#!/bin/sh
set -e

if [ -z "$APP_KEY" ]; then
    echo "Falta a variável APP_KEY (gera uma com: php artisan key:generate --show)" >&2
    exit 1
fi

# a configuração só existe quando o contentor arranca (variáveis de ambiente), por isso a cache é feita aqui
php artisan config:cache
php artisan route:cache
php artisan view:cache

exec "$@"
