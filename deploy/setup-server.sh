#!/usr/bin/env bash
set -euo pipefail

# Provisioning awal PetMarket (Laravel 13 + MariaDB + Redis + Reverb + Nginx + Cloudflared)
# Target: Altare.gg Sandboxes Ubuntu 26.04 LTS (mendukung systemd maupun container non-systemd)

if [ "$(id -u)" -ne 0 ]; then
    echo "[ERROR] Jalankan skrip ini sebagai root." >&2
    exit 1
fi

export DEBIAN_FRONTEND=noninteractive

APP_DIR="${APP_DIR:-/var/www/petmarket}"
APP_DOMAIN="${APP_DOMAIN:-petmarket.grapplecore.my.id}"
APP_PORT="${APP_PORT:-80}"
REPO_URL="${REPO_URL:-https://github.com/fashihunnajib/petmarket.git}"
REPO_BRANCH="${REPO_BRANCH:-main}"
DB_NAME="${DB_NAME:-petmarket}"
DB_USER="${DB_USER:-petmarket}"
DB_PASS="${DB_PASS:-}"
REDIS_PASS="${REDIS_PASS:-}"
SEED_DEMO="${SEED_DEMO:-true}"
CF_TUNNEL_TOKEN="${CF_TUNNEL_TOKEN:-}"

ARCH="$(dpkg --print-architecture)"

is_systemd() {
    [ "$(ps -p 1 -o comm= 2>/dev/null || true)" = "systemd" ] && [ -d /run/systemd/system ]
}

start_service() {
    local svc="$1"
    if is_systemd; then
        systemctl enable --now "$svc"
    else
        service "$svc" start || service "$svc" restart
    fi
}

restart_service() {
    local svc="$1"
    if is_systemd; then
        systemctl restart "$svc"
    else
        service "$svc" restart
    fi
}

reload_service() {
    local svc="$1"
    if is_systemd; then
        systemctl reload-or-restart "$svc"
    else
        service "$svc" reload || service "$svc" restart
    fi
}

run_as_www() {
    if su -s /bin/bash www-data -c "true" >/dev/null 2>&1; then
        su -s /bin/bash www-data -c "cd '${APP_DIR}' && $1"
    else
        (cd "${APP_DIR}" && bash -lc "$1")
    fi
}

stop_mariadb() {
    if is_systemd; then
        systemctl stop mariadb >/dev/null 2>&1 || true
    else
        service mariadb stop >/dev/null 2>&1 || true
    fi
    # Fallback jika service mariadb stop gagal karena ERROR 1698 (unix_socket di sandbox/PRoot)
    if pgrep -x mariadbd >/dev/null 2>&1 || pgrep -x mysqld >/dev/null 2>&1; then
        pkill -TERM -x mariadbd >/dev/null 2>&1 || true
        pkill -TERM -x mysqld >/dev/null 2>&1 || true
        for _ in $(seq 1 15); do
            if ! pgrep -x mariadbd >/dev/null 2>&1 && ! pgrep -x mysqld >/dev/null 2>&1; then
                break
            fi
            sleep 1
        done
    fi
}

echo "==> [1/9] Memeriksa lingkungan sistem (arch=${ARCH}, systemd=$(is_systemd && echo yes || echo no))"
apt-get update -y
apt-get install -y --no-install-recommends \
    ca-certificates \
    curl \
    git \
    gnupg \
    lsb-release \
    openssl \
    procps \
    unzip \
    nginx \
    mariadb-server \
    redis-server \
    supervisor \
    php \
    php-cli \
    php-fpm \
    php-mysql \
    php-redis \
    php-mbstring \
    php-xml \
    php-bcmath \
    php-curl \
    php-zip \
    php-intl \
    php-gd

PHP_VER="$(php -r 'echo PHP_MAJOR_VERSION.".".PHP_MINOR_VERSION;')"
PHP_FPM_SERVICE="php${PHP_VER}-fpm"
PHP_FPM_SOCK="/run/php/php${PHP_VER}-fpm.sock"
echo "==> PHP terdeteksi: ${PHP_VER} (socket: ${PHP_FPM_SOCK})"

echo "==> [2/9] Memasang Composer v2, Node.js 22 LTS, dan cloudflared"
if ! command -v composer >/dev/null 2>&1; then
    curl -fsSL https://getcomposer.org/installer -o /tmp/composer-setup.php
    php /tmp/composer-setup.php --install-dir=/usr/local/bin --filename=composer
    rm -f /tmp/composer-setup.php
fi

NODE_MAJOR=0
if command -v node >/dev/null 2>&1; then
    NODE_MAJOR="$(node -v | sed -E 's/^v([0-9]+).*/\1/')"
fi
if [ "${NODE_MAJOR}" -lt 22 ]; then
    curl -fsSL https://deb.nodesource.com/setup_22.x | bash -
    apt-get install -y nodejs
fi
if ! command -v npm >/dev/null 2>&1; then
    apt-get install -y --no-install-recommends npm
fi

if ! command -v cloudflared >/dev/null 2>&1; then
    case "${ARCH}" in
        amd64|arm64)
            curl -fsSL "https://github.com/cloudflare/cloudflared/releases/latest/download/cloudflared-linux-${ARCH}.deb" -o /tmp/cloudflared.deb
            dpkg -i /tmp/cloudflared.deb
            rm -f /tmp/cloudflared.deb
            ;;
        *)
            echo "[ERROR] Arsitektur ${ARCH} belum didukung otomatis untuk paket .deb cloudflared." >&2
            exit 1
            ;;
    esac
fi

echo "==> [3/9] Konfigurasi PHP-FPM (${PHP_VER})"
cat > "/etc/php/${PHP_VER}/fpm/conf.d/99-petmarket.ini" <<'EOF'
upload_max_filesize = 16M
post_max_size = 20M
memory_limit = 256M
max_execution_time = 60
EOF
mkdir -p /run/php
start_service "${PHP_FPM_SERVICE}"

echo "==> [4/9] Konfigurasi MariaDB & Redis"
if [ -f "${APP_DIR}/.env" ]; then
    if [ -z "${DB_PASS}" ]; then
        DB_PASS="$(grep -E '^DB_PASSWORD=' "${APP_DIR}/.env" | head -n1 | cut -d= -f2- | tr -d '"' || true)"
    fi
    if [ -z "${REDIS_PASS}" ]; then
        REDIS_PASS="$(grep -E '^REDIS_PASSWORD=' "${APP_DIR}/.env" | head -n1 | cut -d= -f2- | tr -d '"' || true)"
    fi
fi
[ -z "${DB_PASS}" ] && DB_PASS="$(openssl rand -hex 16)"
[ -z "${REDIS_PASS}" ] && REDIS_PASS="$(openssl rand -hex 16)"

start_service mariadb
for _ in $(seq 1 15); do
    if bash -c 'exec 3<>/dev/tcp/127.0.0.1/3306' >/dev/null 2>&1; then
        break
    fi
    sleep 1
done

SQL_PROVISION="$(cat <<SQL
USE mysql;
FLUSH PRIVILEGES;
CREATE DATABASE IF NOT EXISTS \`${DB_NAME}\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS '${DB_USER}'@'127.0.0.1' IDENTIFIED BY '${DB_PASS}';
CREATE USER IF NOT EXISTS '${DB_USER}'@'localhost' IDENTIFIED BY '${DB_PASS}';
ALTER USER '${DB_USER}'@'127.0.0.1' IDENTIFIED BY '${DB_PASS}';
ALTER USER '${DB_USER}'@'localhost' IDENTIFIED BY '${DB_PASS}';
GRANT ALL PRIVILEGES ON \`${DB_NAME}\`.* TO '${DB_USER}'@'127.0.0.1';
GRANT ALL PRIVILEGES ON \`${DB_NAME}\`.* TO '${DB_USER}'@'localhost';
FLUSH PRIVILEGES;
SQL
)"

if mariadb -e "SELECT 1;" >/dev/null 2>&1; then
    printf '%s\n' "${SQL_PROVISION}" | mariadb
else
    echo "==> Autentikasi unix_socket root ditolak (umum pada sandbox/PRoot); beralih ke mariadbd --bootstrap"
    stop_mariadb
    mkdir -p /run/mysqld
    chown mysql:mysql /run/mysqld || true
    printf '%s\n' "${SQL_PROVISION}" | mariadbd --bootstrap --user=mysql
    start_service mariadb
    for _ in $(seq 1 15); do
        if bash -c 'exec 3<>/dev/tcp/127.0.0.1/3306' >/dev/null 2>&1; then
            break
        fi
        sleep 1
    done
fi

mariadb -h 127.0.0.1 -P 3306 -u "${DB_USER}" -p"${DB_PASS}" "${DB_NAME}" -e "SELECT 1;" >/dev/null

mkdir -p /run/redis
chown redis:redis /run/redis || true
if grep -qE '^bind ' /etc/redis/redis.conf; then
    sed -i -E 's|^bind .*|bind 127.0.0.1 -::1|' /etc/redis/redis.conf
else
    echo "bind 127.0.0.1 -::1" >> /etc/redis/redis.conf
fi
if grep -qE '^requirepass ' /etc/redis/redis.conf; then
    sed -i -E "s|^requirepass .*|requirepass ${REDIS_PASS}|" /etc/redis/redis.conf
else
    echo "requirepass ${REDIS_PASS}" >> /etc/redis/redis.conf
fi
start_service redis-server || true
restart_service redis-server || redis-server /etc/redis/redis.conf --daemonize yes
for _ in $(seq 1 10); do
    if redis-cli -a "${REDIS_PASS}" --no-auth-warning ping 2>/dev/null | grep -q PONG; then
        break
    fi
    sleep 1
done
redis-cli -a "${REDIS_PASS}" --no-auth-warning ping | grep -q PONG

echo "==> [5/9] Mengambil source code ke ${APP_DIR}"
mkdir -p "$(dirname "${APP_DIR}")"
if [ -d "${APP_DIR}/.git" ]; then
    git config --system --add safe.directory "${APP_DIR}" || true
    git -C "${APP_DIR}" fetch origin "${REPO_BRANCH}"
    git -C "${APP_DIR}" checkout "${REPO_BRANCH}"
    git -C "${APP_DIR}" pull --ff-only origin "${REPO_BRANCH}"
else
    git clone --branch "${REPO_BRANCH}" "${REPO_URL}" "${APP_DIR}"
    git config --system --add safe.directory "${APP_DIR}" || true
fi

echo "==> [6/9] Menyiapkan .env produksi (sebelum build Vite agar VITE_REVERB_* ikut ter-bundle)"
if [ ! -f "${APP_DIR}/.env" ]; then
    cp "${APP_DIR}/deploy/.env.production.example" "${APP_DIR}/.env"
    REVERB_APP_ID="$(shuf -i 100000-999999 -n 1)"
    REVERB_APP_KEY="$(openssl rand -hex 12)"
    REVERB_APP_SECRET="$(openssl rand -hex 20)"
    QRIS_SECRET="$(openssl rand -hex 24)"
    PAYOUT_TOKEN="$(openssl rand -hex 24)"

    sed -i \
        -e "s|^APP_URL=.*|APP_URL=https://${APP_DOMAIN}|" \
        -e "s|^DB_DATABASE=.*|DB_DATABASE=${DB_NAME}|" \
        -e "s|^DB_USERNAME=.*|DB_USERNAME=${DB_USER}|" \
        -e "s|^DB_PASSWORD=.*|DB_PASSWORD=${DB_PASS}|" \
        -e "s|^REDIS_PASSWORD=.*|REDIS_PASSWORD=${REDIS_PASS}|" \
        -e "s|^REVERB_APP_ID=.*|REVERB_APP_ID=${REVERB_APP_ID}|" \
        -e "s|^REVERB_APP_KEY=.*|REVERB_APP_KEY=${REVERB_APP_KEY}|" \
        -e "s|^REVERB_APP_SECRET=.*|REVERB_APP_SECRET=${REVERB_APP_SECRET}|" \
        -e "s|^VITE_REVERB_HOST=.*|VITE_REVERB_HOST=\"${APP_DOMAIN}\"|" \
        -e "s|^QRIS_WEBHOOK_SECRET=.*|QRIS_WEBHOOK_SECRET=${QRIS_SECRET}|" \
        -e "s|^PAYOUT_WEBHOOK_TOKEN=.*|PAYOUT_WEBHOOK_TOKEN=${PAYOUT_TOKEN}|" \
        "${APP_DIR}/.env"
fi

echo "==> [7/9] Install dependency PHP & build aset frontend"
cd "${APP_DIR}"
COMPOSER_ALLOW_SUPERUSER=1 composer install --no-dev --optimize-autoloader --no-interaction

if [ "${ARCH}" = "amd64" ]; then
    npm ci --no-audit --no-fund
else
    npm install --no-audit --no-fund
fi
npm run build

chown -R www-data:www-data "${APP_DIR}"
chmod 640 "${APP_DIR}/.env"
chmod -R ug+rwx "${APP_DIR}/storage" "${APP_DIR}/bootstrap/cache"

if grep -qE '^APP_KEY=$' "${APP_DIR}/.env"; then
    run_as_www "php artisan key:generate --force"
fi

run_as_www "php artisan storage:link || true"
run_as_www "php artisan migrate --force"
if [ "${SEED_DEMO}" = "true" ]; then
    run_as_www "php artisan db:seed --force"
fi
run_as_www "php artisan optimize"

echo "==> [8/9] Memasang konfigurasi Nginx & Supervisor"
sed \
    -e "s|__APP_DOMAIN__|${APP_DOMAIN}|g" \
    -e "s|__APP_PORT__|${APP_PORT}|g" \
    -e "s|__PHP_FPM_SOCK__|${PHP_FPM_SOCK}|g" \
    "${APP_DIR}/deploy/nginx-petmarket.conf" > /etc/nginx/sites-available/petmarket

rm -f /etc/nginx/sites-enabled/default
ln -sfn /etc/nginx/sites-available/petmarket /etc/nginx/sites-enabled/petmarket
nginx -t
if ! (start_service nginx && reload_service nginx); then
    echo "[ERROR] Nginx gagal start pada 127.0.0.1:${APP_PORT}. Jika port <1024 dibatasi sandbox, jalankan ulang dengan APP_PORT=8081 lalu arahkan Cloudflare Tunnel ke http://127.0.0.1:8081" >&2
    exit 1
fi

cp "${APP_DIR}/deploy/supervisor-petmarket.conf" /etc/supervisor/conf.d/petmarket.conf
start_service supervisor
for _ in $(seq 1 10); do
    if supervisorctl pid >/dev/null 2>&1; then
        break
    fi
    sleep 1
done
supervisorctl reread
supervisorctl update
supervisorctl restart petmarket-worker:* petmarket-reverb petmarket-scheduler || supervisorctl start all

# Helper untuk menyalakan ulang semua service jika container non-systemd mengalami restart
cat > /usr/local/bin/petmarket-services-up.sh <<EOF
#!/usr/bin/env bash
set -euo pipefail
mkdir -p /run/php /run/mysqld /run/redis
chown mysql:mysql /run/mysqld || true
chown redis:redis /run/redis || true
service mariadb start || true
service redis-server start || redis-server /etc/redis/redis.conf --daemonize yes || true
service ${PHP_FPM_SERVICE} start || true
service nginx start || true
service supervisor start || true
supervisorctl status || true
EOF
chmod +x /usr/local/bin/petmarket-services-up.sh

echo "==> [9/9] Konfigurasi Cloudflare Tunnel (cloudflared)"
if [ -n "${CF_TUNNEL_TOKEN}" ]; then
    if is_systemd; then
        cloudflared service uninstall >/dev/null 2>&1 || true
        cloudflared service install "${CF_TUNNEL_TOKEN}"
        systemctl enable --now cloudflared
    else
        cat > /etc/supervisor/conf.d/petmarket-cloudflared.conf <<EOF
[program:petmarket-cloudflared]
command=/usr/bin/cloudflared tunnel --no-autoupdate run --token ${CF_TUNNEL_TOKEN}
autostart=true
autorestart=true
user=root
redirect_stderr=true
stdout_logfile=/var/log/cloudflared.log
stdout_logfile_maxbytes=10MB
stdout_logfile_backups=3
EOF
        chmod 600 /etc/supervisor/conf.d/petmarket-cloudflared.conf
        supervisorctl reread
        supervisorctl update
        supervisorctl restart petmarket-cloudflared || supervisorctl start petmarket-cloudflared
    fi
    echo "==> Cloudflare Tunnel aktif untuk https://${APP_DOMAIN}"
else
    echo ""
    echo "======================================================================"
    echo " Setup server lokal selesai! Langkah terakhir: hubungkan Cloudflare Tunnel"
    echo "======================================================================"
    if is_systemd; then
        echo " Jalankan: cloudflared service install <CF_TUNNEL_TOKEN>"
    else
        echo " Jalankan ulang dengan token:"
        echo "   CF_TUNNEL_TOKEN='<TOKEN_ANDA>' bash ${APP_DIR}/deploy/setup-server.sh"
    fi
fi

echo ""
echo "==> Cek kesehatan lokal:"
curl -sS -o /dev/null -w "Health /up -> HTTP %{http_code}\n" -H "Host: ${APP_DOMAIN}" -H "X-Forwarded-Proto: https" "http://127.0.0.1:${APP_PORT}/up"
supervisorctl status || true
