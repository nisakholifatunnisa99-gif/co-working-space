#!/usr/bin/env bash
set -euo pipefail

cd /var/www/html

# Pastikan direktori storage & cache tersedia dan dapat ditulis oleh www-data
# (penting saat volume persisten baru di-mount ke storage/app/public)
mkdir -p \
    storage/app/public \
    storage/app/private \
    storage/framework/cache/data \
    storage/framework/cache/locks \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache

chown -R www-data:www-data storage bootstrap/cache

# Pastikan symlink public/storage -> storage/app/public tersedia
if [ ! -L public/storage ]; then
    rm -rf public/storage
    php artisan storage:link --no-interaction
fi

# Cache konfigurasi, route, dan view menggunakan env runtime dari Coolify
php artisan config:cache --no-interaction
php artisan route:cache --no-interaction
php artisan view:cache --no-interaction

# Jalankan migrasi otomatis jika diaktifkan (default: true)
if [ "${AUTO_MIGRATE:-true}" = "true" ]; then
    php artisan migrate --force --no-interaction
fi

# Jalankan seeder demo hanya jika diminta eksplisit (default: false)
if [ "${AUTO_SEED:-false}" = "true" ]; then
    php artisan db:seed --force --no-interaction
fi

exec "$@"
