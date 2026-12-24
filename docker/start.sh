#!/bin/sh
set -eu

export PORT="${PORT:-8080}"

echo "[startup] Menyiapkan direktori storage (aman untuk Railway Volume di /app/storage/app)..."
mkdir -p \
    /app/storage/app/public \
    /app/storage/app/private \
    /app/storage/framework/cache/data \
    /app/storage/framework/sessions \
    /app/storage/framework/views \
    /app/storage/logs \
    /app/bootstrap/cache

chown -R www-data:www-data /app/storage /app/bootstrap/cache
chmod -R ug+rwx /app/storage /app/bootstrap/cache
# Pastikan user nginx (Alpine) bisa membaca file publik di Railway Volume, sedangkan private tetap terkunci.
chmod a+rx /app/storage /app/storage/app
chmod -R a+rX /app/storage/app/public
chmod 770 /app/storage/app/private

echo "[startup] Membuat ulang symlink public/storage..."
rm -rf /app/public/storage /app/public/hot
php /app/artisan storage:link --no-interaction || true

echo "[startup] Cache config dan view Laravel..."
php /app/artisan config:clear --no-interaction
php /app/artisan config:cache --no-interaction
php /app/artisan view:cache --no-interaction
# Catatan: route:cache sengaja tidak dijalankan karena routes/web.php memakai closure pada route '/'.

echo "[startup] Mengonfigurasi Nginx pada port ${PORT}..."
envsubst '${PORT}' < /etc/nginx/templates/default.conf.template > /etc/nginx/http.d/default.conf

echo "[startup] Menjalankan PHP-FPM dan Nginx..."
php-fpm -F &
exec nginx -g "daemon off;"
