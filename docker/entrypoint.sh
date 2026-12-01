#!/bin/sh
set -eu

install -d -o www-data -g www-data -m 0750 var/cache var/log
runuser -u www-data -- php bin/console doctrine:migrations:migrate --no-interaction

exec docker-php-entrypoint "$@"
