#!/usr/bin/env bash
set -euo pipefail

# Skrip redeploy cepat PetMarket di Altare.gg Ubuntu 26.04

if [ "$(id -u)" -ne 0 ]; then
    echo "[ERROR] Jalankan skrip ini sebagai root." >&2
    exit 1
fi

APP_DIR="${APP_DIR:-/var/www/petmarket}"
REPO_BRANCH="${REPO_BRANCH:-main}"
ARCH="$(dpkg --print-architecture)"
PHP_VER="$(php -r 'echo PHP_MAJOR_VERSION.".".PHP_MINOR_VERSION;')"
PHP_FPM_SERVICE="php${PHP_VER}-fpm"

is_systemd() {
    [ "$(ps -p 1 -o comm= 2>/dev/null || true)" = "systemd" ] && [ -d /run/systemd/system ]
}

run_as_www() {
    if su -s /bin/bash www-data -c "true" >/dev/null 2>&1; then
        su -s /bin/bash www-data -c "cd '${APP_DIR}' && $1"
    else
        (cd "${APP_DIR}" && bash -lc "$1")
    fi
}

cd "${APP_DIR}"

echo "==> [1/5] Pull perubahan terbaru dari branch ${REPO_BRANCH}"
git config --system --add safe.directory "${APP_DIR}" || true
git fetch origin "${REPO_BRANCH}"
git checkout "${REPO_BRANCH}"
git pull --ff-only origin "${REPO_BRANCH}"

echo "==> [2/5] Install dependency PHP & build ulang aset Vite"
COMPOSER_ALLOW_SUPERUSER=1 composer install --no-dev --optimize-autoloader --no-interaction
if [ "${ARCH}" = "amd64" ]; then
    npm ci --no-audit --no-fund
else
    npm install --no-audit --no-fund
fi
npm run build

echo "==> [3/5] Atur permission & jalankan migrasi + cache produksi"
chown -R www-data:www-data "${APP_DIR}"
chmod 640 "${APP_DIR}/.env"
chmod -R ug+rwx "${APP_DIR}/storage" "${APP_DIR}/bootstrap/cache"

run_as_www "php artisan migrate --force"
run_as_www "php artisan optimize"

echo "==> [4/5] Restart worker, Reverb, dan reload PHP-FPM"
run_as_www "php artisan queue:restart"
run_as_www "php artisan reverb:restart"

if is_systemd; then
    systemctl reload-or-restart "${PHP_FPM_SERVICE}"
else
    service "${PHP_FPM_SERVICE}" reload || service "${PHP_FPM_SERVICE}" restart
fi

echo "==> [5/5] Status layanan"
supervisorctl status || true
