#!/bin/sh
set -e

echo "Waiting for database..."
until php bin/console dbal:run-sql "SELECT 1" >/dev/null 2>&1; do
    sleep 2
done
echo "Database is up."

if [ "${RUN_MIGRATIONS:-true}" = "true" ]; then
    echo "Running migrations..."
    php bin/console doctrine:migrations:migrate --no-interaction
fi

exec "$@"
