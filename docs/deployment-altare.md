# Panduan Deploy PetMarket di Altare.gg Sandbox (Ubuntu 26.04)

Panduan ini menjelaskan cara men-deploy project **PetMarket** (`github.com/fashihunnajib/petmarket`) — menggunakan **Laravel 13**, **Livewire 4**, **MariaDB**, **Redis (`phpredis`)**, **Laravel Reverb**, dan **Vite 8** — ke **Altare.gg Sandboxes (Ubuntu 26.04 LTS)** dan mengeksposnya ke publik pada **`https://petmarket.grapplecore.my.id`** via **Cloudflare Tunnel (`cloudflared`)** tanpa mengganggu root domain `grapplecore.my.id`.

---

## Arsitektur Singkat

- **Cloudflare Edge + Cloudflare Tunnel (`cloudflared`)**: Menangani SSL/TLS HTTPS, DNS CNAME untuk `petmarket.grapplecore.my.id`, dan WebSocket (`wss://`), lalu meneruskan traffic ke `http://127.0.0.1:80` di dalam sandbox (tidak memerlukan port 80/443 publik di Altare.gg).
- **Nginx (`127.0.0.1:80`)**: Hanya listen di loopback agar header `X-Forwarded-*` tidak dapat dipalsukan dari luar. Meneruskan request PHP ke **PHP-FPM** (PHP 8.5 bawaan Ubuntu 26.04) dan upgrade WebSocket `/app/` ke **Laravel Reverb (`127.0.0.1:8080`)**.
- **MariaDB (`127.0.0.1:3306`) & Redis (`127.0.0.1:6379`)**: Database utama + cache, session, dan queue (`phpredis`).
- **Supervisor**: Menjaga 3 proses Laravel tetap hidup — `petmarket-worker` (2 proses queue Redis), `petmarket-reverb` (WebSocket server), dan `petmarket-scheduler` (`schedule:work` untuk `ordering:release-scheduled` tiap menit).

---

## Langkah 1: Push Perubahan Kesiapan Produksi ke GitHub

Dari komputer lokal Anda, pastikan perubahan terbaru (termasuk `bootstrap/app.php`, `database/seeders/DatabaseSeeder.php`, dan folder `deploy/`) sudah di-commit dan di-push ke branch `main`:

```bash
git status
git add bootstrap/app.php database/seeders/DatabaseSeeder.php tests/Feature/DeploymentReadinessTest.php deploy/ docs/deployment-altare.md
git commit -m "chore: prepare production deployment for Altare.gg and Cloudflare Tunnel"
git push origin main
```

---

## Langkah 2: Buat Cloudflare Tunnel untuk `petmarket.grapplecore.my.id`

Karena domain `grapplecore.my.id` sudah dikelola di Cloudflare:

1. Buka **Cloudflare Zero Trust Dashboard**: <https://one.dash.cloudflare.com/>
2. Masuk ke menu **Networks** → **Connectors** (atau **Tunnels**) → klik **Create a tunnel**.
3. Pilih **Cloudflared** → beri nama tunnel (misalnya `petmarket-altare`) → klik **Save tunnel**.
4. Pada halaman **Install and run a connector**, salin **token** panjang yang ada setelah `--token` (format `eyJhIjoi...`). Simpan token ini sementara (jangan di-commit ke Git).
5. Klik **Next** ke tab **Published application routes / Public Hostname**, lalu isi:
   - **Subdomain**: `petmarket`
   - **Domain**: `grapplecore.my.id`
   - **Path**: *(kosongkan)*
   - **Service Type**: `HTTP`
   - **URL**: `127.0.0.1:80`
6. Klik **Save tunnel**. Cloudflare otomatis membuat DNS CNAME untuk `petmarket.grapplecore.my.id` tanpa mengubah record root `grapplecore.my.id`.

> **Tips Cloudflare**: Pastikan di dashboard Cloudflare (`grapplecore.my.id` → **Network**) opsi **WebSockets** dalam keadaan **ON** (default sudah ON di semua paket termasuk Free).

---

## Langkah 3: Login SSH ke Altare.gg Sandbox & Jalankan Setup

Login sebagai `root`:

```bash
ssh root@sg-sgp07.altare.global -p 25793
```

### Cara Cepat (Otomatis via `deploy/setup-server.sh`)

Clone repo sementara atau langsung clone ke `/var/www/petmarket`, lalu jalankan skrip setup sambil menyertakan token Cloudflare Tunnel Anda:

```bash
apt-get update -y && apt-get install -y git
git clone https://github.com/fashihunnajib/petmarket.git /var/www/petmarket

CF_TUNNEL_TOKEN="TEMPEL_TOKEN_CLOUDFLARED_DI_SINI" \
APP_DOMAIN="petmarket.grapplecore.my.id" \
SEED_DEMO="true" \
bash /var/www/petmarket/deploy/setup-server.sh
```

> **Catatan variabel opsional**:
> - Jika ingin menjalankan setup dulu lalu memasang token Cloudflare belakangan, hilangkan `CF_TUNNEL_TOKEN=...`.
> - Jika ingin database kosong tanpa data demo, ubah `SEED_DEMO="false"`.
> - Jika repo Anda bersifat private, gunakan SSH key / Personal Access Token pada `REPO_URL`.

Skrip `setup-server.sh` otomatis:
1. Mendeteksi arsitektur CPU (`amd64`/`arm64`) dan apakah container memakai `systemd` atau non-`systemd`.
2. Menginstall **Nginx**, **MariaDB**, **Redis**, **Supervisor**, **PHP 8.5** + ekstensi (`fpm`, `cli`, `mysql`, `redis`, `mbstring`, `xml`, `bcmath`, `curl`, `zip`, `intl`, `gd`), **Composer v2**, **Node.js 22 LTS**, dan **`cloudflared`**.
3. Menyetel limit upload PHP (`16M`) & Nginx (`16M`).
4. Membuat database & user MariaDB `petmarket` serta mengaktifkan password (`requirepass`) dan bind lokal pada Redis.
5. Menghasilkan `/var/www/petmarket/.env` dengan secret acak (`APP_KEY`, `DB_PASSWORD`, `REDIS_PASSWORD`, `REVERB_APP_*`, `QRIS_WEBHOOK_SECRET`, `PAYOUT_WEBHOOK_TOKEN`).
6. Menjalankan `composer install --no-dev`, `npm ci && npm run build` (setelah `.env` jadi agar `VITE_REVERB_*` ter-bundle), `storage:link`, `migrate --force`, `db:seed --force`, dan `optimize`.
7. Memasang konfigurasi Nginx + Supervisor + `cloudflared` dan langsung menjalankan seluruh layanan.

---

## Langkah 4: Verifikasi Setelah Deploy

### 1. Verifikasi dari Dalam Server (SSH)

```bash
# Cek HTTP app melalui Nginx lokal dengan header proxy HTTPS
curl -sI -H "Host: petmarket.grapplecore.my.id" -H "X-Forwarded-Proto: https" http://127.0.0.1/up

# Cek semua worker Supervisor (harus RUNNING)
supervisorctl status

# Cek port lokal (80 Nginx, 3306 MariaDB, 6379 Redis, 8080 Reverb)
ss -tulpn | grep -E ':(80|3306|6379|8080)\b'

# Cek koneksi Redis dengan password dari .env
REDIS_PASS=$(grep '^REDIS_PASSWORD=' /var/www/petmarket/.env | cut -d= -f2-)
redis-cli -a "$REDIS_PASS" --no-auth-warning ping
```

### 2. Verifikasi dari Browser

1. Buka `https://petmarket.grapplecore.my.id` — pastikan halaman utama tampil normal dengan gembok HTTPS dan tanpa error *Mixed Content* di DevTools Console.
2. Buka `https://grapplecore.my.id` — pastikan root domain tetap berjalan seperti sebelumnya.
3. Login di `https://petmarket.grapplecore.my.id/login` memakai akun demo:
   - Admin: `admin@petmarket.test` / `password`
   - Tenant: `tenant@petmarket.test` / `password`
   - Petonar: `petonar@petmarket.test` / `password`
4. Cek koneksi **Reverb WebSocket**: buka DevTools → tab **Network** → filter **WS** → pastikan koneksi `wss://petmarket.grapplecore.my.id/app/...` berstatus **`101 Switching Protocols`**.
5. Uji upload foto produk di portal tenant dan pastikan gambar muncul dari `/storage/products/...`.

---

## Langkah 5: Keamanan Wajib Pasca-Deploy

### Ganti Password Akun Demo

Segera ubah password akun demo di server produksi lewat Tinker agar tidak disalahgunakan:

```bash
su -s /bin/bash www-data -c "cd /var/www/petmarket && php artisan tinker --execute=\"
\\App\\Models\\User::where('email', 'admin@petmarket.test')->first()?->forceFill(['password' => bcrypt('GantiPasswordAdminKuat123!')])->save();
\\App\\Models\\User::where('email', 'tenant@petmarket.test')->first()?->forceFill(['password' => bcrypt('GantiPasswordTenantKuat123!')])->save();
\\App\\Models\\User::where('email', 'petonar@petmarket.test')->first()?->forceFill(['password' => bcrypt('GantiPasswordPetonarKuat123!')])->save();
\""
```

### (Opsional) Mengaktifkan Pengiriman Email SMTP

Saat ini `.env` memakai `MAIL_MAILER=log` sehingga link verifikasi registrasi user baru tercatat di `/var/www/petmarket/storage/logs/laravel-*.log`. Saat sudah siap memakai SMTP (mis. Brevo, Resend, Mailgun, atau Gmail App Password), edit `/var/www/petmarket/.env`:

```dotenv
MAIL_MAILER=smtp
MAIL_HOST=smtp-relay.brevo.com
MAIL_PORT=587
MAIL_USERNAME=user-smtp-anda
MAIL_PASSWORD=password-smtp-anda
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS="noreply@grapplecore.my.id"
MAIL_FROM_NAME="${APP_NAME}"
```

Lalu refresh cache konfigurasi:

```bash
su -s /bin/bash www-data -c "cd /var/www/petmarket && php artisan config:cache"
```

---

## Redeploy Saat Ada Update Kode

Setiap kali ada perubahan baru yang sudah di-push ke branch `main`:

```bash
ssh root@sg-sgp07.altare.global -p 25793
bash /var/www/petmarket/deploy/deploy.sh
```

---

## Troubleshooting

- **Sandbox membatasi port `< 1024` (Nginx gagal bind port `80`)**:
  Jalankan ulang setup dengan `APP_PORT=8081` lalu ubah target URL di Cloudflare Zero Trust Tunnel menjadi `http://127.0.0.1:8081`:
  ```bash
  APP_PORT=8081 CF_TUNNEL_TOKEN="TEMPEL_TOKEN_DI_SINI" bash /var/www/petmarket/deploy/setup-server.sh
  ```
- **Error `ERROR 1698 (28000): Access denied for user 'root'@'localhost'` pada MariaDB**:
  Skrip `setup-server.sh` sudah otomatis menangani ini dengan fallback `mariadbd --bootstrap --user=mysql` dan mengakses database memakai user aplikasi `petmarket` melalui TCP `127.0.0.1:3306`.
- **Sandbox non-`systemd` baru saja restart dan website tidak merespons (`502` / Cloudflare `1033`)**:
  Jalankan helper berikut untuk menyalakan kembali semua service sekaligus:
  ```bash
  /usr/local/bin/petmarket-services-up.sh
  ```
- **Cek log aplikasi, Nginx, Reverb, Queue, dan Tunnel**:
  ```bash
  tail -n 100 /var/www/petmarket/storage/logs/laravel-*.log
  tail -n 100 /var/www/petmarket/storage/logs/worker.log
  tail -n 100 /var/www/petmarket/storage/logs/reverb.log
  tail -n 100 /var/www/petmarket/storage/logs/scheduler.log
  tail -n 100 /var/log/nginx/error.log
  # Jika systemd:
  journalctl -u cloudflared -n 50 --no-pager
  # Jika non-systemd:
  tail -n 100 /var/log/cloudflared.log
  ```
- **WebSocket Reverb gagal konek setelah mengganti `REVERB_APP_KEY` di `.env`**:
  Ingat bahwa `VITE_REVERB_*` dibungkus saat build frontend. Jalankan ulang build aset dan restart Reverb:
  ```bash
  cd /var/www/petmarket && npm run build
  su -s /bin/bash www-data -c "cd /var/www/petmarket && php artisan config:cache && php artisan reverb:restart"
  ```
- **Error `Permission denied` di `storage/logs`**:
  Pastikan semua perintah `artisan` dijalankan sebagai `www-data`, atau perbaiki ownership:
  ```bash
  chown -R www-data:www-data /var/www/petmarket/storage /var/www/petmarket/bootstrap/cache
  ```
