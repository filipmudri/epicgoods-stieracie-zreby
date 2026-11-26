#!/bin/sh
# Štart kontajnera na Render.com
set -e
cd /var/www/html

# 1) Apache počúva na porte, ktorý pridelí Render
PORT="${PORT:-10000}"
sed -i "s/^Listen .*/Listen ${PORT}/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:[0-9]*>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# 2) APP_KEY – ak nie je zadaný v Render Environment, vygeneruje sa pri štarte
if [ -z "${APP_KEY}" ]; then
    APP_KEY="$(php artisan key:generate --show --no-ansi)"
    export APP_KEY
fi

# 3) Databáza – Render free má dočasný disk, preto pri každom štarte
#    vytvoríme čistú SQLite databázu s predvolenými výhrami (vždy čisté demo).
touch database/database.sqlite
php artisan migrate:fresh --seed --force --no-interaction

# 4) Cache konfigurácie, routes a views (rýchlejší beh)
php artisan config:cache
php artisan route:cache
php artisan view:cache

chown -R www-data:www-data storage bootstrap/cache database

exec apache2-foreground
