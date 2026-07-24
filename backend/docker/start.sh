#!/bin/bash
set -e

echo "=== Lunara Sports — Backend Startup ==="

# Generate app key jika belum ada
if [ -z "$APP_KEY" ]; then
    echo "[INFO] Generating APP_KEY..."
    php artisan key:generate --force
fi

# Jalankan migration database
echo "[INFO] Running database migrations..."
php artisan migrate --force

# Optimize cache untuk production
echo "[INFO] Caching config, routes, views..."
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Storage symlink (untuk file upload)
echo "[INFO] Creating storage symlink..."
php artisan storage:link || true

echo "[INFO] Starting Apache..."
apache2-foreground
