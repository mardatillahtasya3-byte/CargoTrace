#!/usr/bin/env bash
set -e

cd /var/www/html

# Configure Apache to listen on Railway's assigned PORT
PORT="${PORT:-8080}"
sed -ri "s/Listen [0-9]+/Listen ${PORT}/g" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/g" /etc/apache2/sites-available/000-default.conf

# Fallback key generation only if APP_KEY was not provided in Railway Variables
if [ -z "${APP_KEY:-}" ]; then
    echo "WARNING: APP_KEY is not set in Railway Variables. Generating a temporary fallback key."
    touch .env
    php artisan key:generate --force
fi

# Ensure SQLite file exists if SQLite connection is active
if [ "${DB_CONNECTION:-sqlite}" = "sqlite" ]; then
    DB_FILE="${DB_DATABASE:-database/database.sqlite}"
    mkdir -p "$(dirname "${DB_FILE}")"
    touch "${DB_FILE}"
    chown -R www-data:www-data "$(dirname "${DB_FILE}")"
fi

# Wait briefly for external MySQL if Railway DB is still booting
if [ "${DB_CONNECTION:-}" = "mysql" ]; then
    for i in $(seq 1 15); do
        if php -r 'try { new PDO("mysql:host=".getenv("DB_HOST").";port=".(getenv("DB_PORT") ?: 3306).";dbname=".getenv("DB_DATABASE"), getenv("DB_USERNAME"), getenv("DB_PASSWORD")); exit(0); } catch (Throwable $e) { exit(1); }'; then
            break
        fi
        echo "Waiting for MySQL connection (${i}/15)..."
        sleep 2
    done
fi

# Run migrations automatically
php artisan migrate --force

# Seed demo data only if users table is currently empty
if php -r '
require "vendor/autoload.php";
$app = require "bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
exit(App\Models\User::count() === 0 ? 0 : 1);
'; then
    echo "Seeding initial CargoTrace demo data..."
    php artisan db:seed --force
fi

# Rebuild production caches with live environment variables
php artisan config:cache
php artisan route:cache
php artisan view:cache

chown -R www-data:www-data storage bootstrap/cache database

exec apache2-foreground
