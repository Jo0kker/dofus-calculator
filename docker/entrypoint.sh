#!/bin/sh
set -e
: "${APP_KEY:?APP_KEY doit être fournie par le gestionnaire de secrets}"

# Attendre que la base de données soit prête
echo "Waiting for database..."
while ! nc -z "${DB_HOST:-localhost}" "${DB_PORT:-5432}"; do
    sleep 1
done
echo "Database is ready!"

mkdir -p storage/app/public storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache

# Lancer les migrations
echo "Running migrations..."
php artisan migrate --force

# Clear and cache configurations
echo "Optimizing application..."
php artisan config:clear

php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache

# Storage link
php artisan storage:link 2>/dev/null || true

# Les clés Passport à la racine de storage peuvent être montées en lecture seule.
chown -R www-data:www-data storage/app storage/framework storage/logs bootstrap/cache
chmod 600 bootstrap/cache/config.php

echo "Application ready!"

# Start supervisord
exec "$@"
