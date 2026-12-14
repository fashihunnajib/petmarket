# PetMarket — Platform Marketplace Multi-Tenant Hewan Peliharaan & Perlengkapan

[![Laravel](https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white)](https://laravel.com)
[![PHP](https://img.shields.io/badge/PHP-8.3%2B-777BB4?logo=php&logoColor=white)](https://www.php.net)
[![Livewire](https://img.shields.io/badge/Livewire-4-FB70A9?logo=livewire&logoColor=white)](https://livewire.laravel.com)
[![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-v4-06B6D4?logo=tailwindcss&logoColor=white)](https://tailwindcss.com)
[![MariaDB](https://img.shields.io/badge/MariaDB-Database-003545?logo=mariadb&logoColor=white)](https://mariadb.org)
[![Redis](https://img.shields.io/badge/Redis-Cache_%26_Queue-DC382D?logo=redis&logoColor=white)](https://redis.io)

**PetMarket** adalah aplikasi web *marketplace* berarsitektur **multi-tenant Modular Monolith** berbasis **Laravel 13** dan **Livewire 4** untuk memfasilitasi jual beli hewan peliharaan (*animal*) serta pakan, obat-obatan, kandang, dan perlengkapan perawatan (*good*) dari berbagai *pet shop* (tenant) secara terisolasi dalam satu platform.

- **Aplikasi Live (Produksi)**: <https://petmarket.grapplecore.my.id>
- **Laporan Akhir (Markdown)**: [docs/laporan-akhir.md](docs/laporan-akhir.md)
- **Panduan Deployment Produksi**: [docs/deployment-altare.md](docs/deployment-altare.md)

---

## Daftar Isi

- [Fitur Utama](#fitur-utama)
- [Arsitektur & Tech Stack](#arsitektur--tech-stack)
- [Struktur Direktori](#struktur-direktori)
- [Portal & Rute Utama](#portal--rute-utama)
- [Instalasi Lokal](#instalasi-lokal)
- [Akun Demo Lokal (Seeder)](#akun-demo-lokal-seeder)
- [Pengujian & Quality Gate](#pengujian--quality-gate)
- [Deployment Produksi](#deployment-produksi)
- [Batasan & Status Pengembangan](#batasan--status-pengembangan)
- [Tim Pengembang](#tim-pengembang)
- [Lisensi](#lisensi)

---

## Fitur Utama

### 1. Portal Pelanggan & Publik (`/`, `/toko/{shop}`, `/pesanan*`)
- **Katalog Produk Multi-Tenant**: Penelusuran produk lintas *pet shop* aktif dengan pencarian nama produk atau ras hewan (`breed`), filter tipe (`animal` / `good`), kategori aktif, rentang harga, serta *pagination* (`PublicCatalogQuery`).
- **Keranjang Belanja Lintas-Tenant**: Menambahkan item dari beberapa toko ke dalam satu keranjang (`CartService`, Livewire `ordering::cart`), mengubah jumlah, dan memilih item secara parsial saat *checkout*.
- **Checkout Atomik & Pre-Order Terjadwal**: `CheckoutService` mengunci stok (`lockForUpdate`), membuat 1 `Order` induk dan memecahnya otomatis menjadi 1..N `TenantOrder` per toko dengan *snapshot* pajak, biaya layanan, dan komisi, serta mendukung *pre-order* terjadwal (dirilis otomatis setiap menit oleh *scheduler* `ordering:release-scheduled`).
- **Pembayaran QRIS Dinamis & Real-Time**: Pembangkitan QRIS dinamis (`bacon/bacon-qr-code`, masa berlaku 15 menit) beserta pembaruan status pelunasan secara *real-time* via **Laravel Reverb** (`PaymentVerified`), riwayat `/pesanan-saya`, dan pelacakan pesanan (`/pesanan/{order}`).
- **Autentikasi & Buka Toko Mandiri**: Registrasi, login, verifikasi email, reset password, dukungan 2FA & Passkey (Laravel Fortify), serta pengajuan buka toko mandiri (`/buka-toko`) dengan notifikasi email (`TenantRegisteredMail`).

### 2. Portal Operator Tenant (`/tenant/{tenant:slug}/*`)
- **Dashboard KPI Toko**: Ringkasan pendapatan, saldo tersedia, jumlah produk aktif, dan daftar pesanan terbaru.
- **Manajemen Produk (`animal` & `good`)**: CRUD produk, unggah foto ke `public` storage (`/storage/products`), kelola stok, toggle ketersediaan, serta detail spesifik hewan (`product_animals`: ras, usia, gender, vaksinasi, berat, riwayat kesehatan).
- **Lokasi & Radius Layanan**: Pengaturan titik koordinat toko (`latitude`, `longitude`) dan batas radius pengiriman maksimal (`1–100 km`).
- **Pengelolaan Pesanan & Mutasi Stok Idempoten**: Transisi status (`new_order` → `processing` → `in_transit` → `completed` / `cancelled`) dengan pemotongan stok idempoten (`sale`) dan pengembalian stok otomatis saat dibatalkan (`restock`) di `product_stock_movements`.
- **Saldo, Rekening Bank & Penarikan Dana (*Withdrawal*)**: Penyimpanan nomor rekening bank terenkripsi (`Crypt::encryptString`), riwayat *ledger*, dan pengajuan penarikan saldo minimal Rp50.000 dengan mekanisme kunci saldo (`available_amount` → `held_amount` + `active_tenant_lock`).

### 3. Portal Super Admin (`/admin/*`)
- **Manajemen & Verifikasi Tenant**: CRUD tenant, aktivasi/penangguhan toko instan disertai pengiriman email otomatis (`TenantApprovedMail` & `TenantSuspendedMail`).
- **Manajemen Pembayaran QRIS**: Pemantauan seluruh transaksi QRIS (`/admin/payments`), pembuatan tagihan, regenerasi QR, kedaluwarsa manual, serta simulasi pelunasan sandbox.
- **Verifikasi & Payout Penarikan Dana**: Peninjauan antrean *withdrawal* (`/admin/withdrawals`), persetujuan via `PayoutGatewayService` (sandbox / Xendit) + webhook `/api/webhooks/payout`, atau penolakan dengan pengembalian saldo otomatis ke `available_amount`.
- **Pengaturan Tarif Global & Audit Log**: Konfigurasi tarif pajak, biaya layanan, komisi default, batas radius maksimal (`/admin/settings`), dan pencatatan *audit trail* (`audit_logs`).

### 4. Keamanan Multi-Tenant & Integritas Keuangan
- **Isolasi 3 Lapis**: Grup rute terpusat `PortalRoutes`, middleware `SetTenantContext` + `scopeBindings()`, *global scope* `BelongsToTenant`, Policies (`ProductPolicy`, `TenantOrderPolicy`, `WithdrawalPolicy`), dan *composite foreign key* `(tenant_id, ...)` di MariaDB.
- **Webhook Idempoten & Append-Only Ledger**: Verifikasi *signature* **HMAC-SHA256** (*fail-closed*) pada `/webhooks/qris`, validasi `X-Callback-Token` (`hash_equals`) pada `/api/webhooks/payout`, serta `SettlePayment` berbasis buku besar *append-only* (`ledger_entries`, `platform_ledger_entries`, `payment_allocations`, `outbox_events`) dengan invarian selisih pemecahan **Rp0**.

---

## Arsitektur & Tech Stack

```mermaid
flowchart TB
    subgraph Client["Antarmuka Pengguna (Blade + Livewire 4 + Flux UI + Tailwind v4 + Echo)"]
        U1["Pelanggan (Desktop / Mobile)"]
        U2["Operator Tenant (Pet Shop)"]
        U3["Super Admin & Payment Webhook"]
    end

    subgraph Routing["Routing & Keamanan Terpusat (PortalRoutes + Fortify)"]
        P1["Customer: /, /toko/{shop}, /pesanan*"]
        P2["Tenant: /tenant/{tenant:slug}/* (auth, verified, tenant, scopeBindings)"]
        P3["Admin: /admin/* (auth, verified, role:admin)"]
        P4["Webhook: /webhooks/qris (HMAC) & /api/webhooks/payout (Token)"]
    end

    subgraph Modules["Modular Monolith (app/Modules/*)"]
        M1["Catalog"]
        M2["Ordering"]
        M3["Payments"]
        M4["Admin"]
        M5["Shipping & Reporting*"]
    end

    subgraph Infra["Data & Runtime"]
        DB[("MariaDB (37 Tabel)")]
        RD[("Redis (Cache, Session, Queue)")]
        RV["Laravel Reverb (WebSocket)"]
    end

    Client --> Routing --> Modules
    Modules --> DB
    Modules --> RD
    M3 --> RV
```

| Lapisan | Teknologi |
| :--- | :--- |
| **Backend** | PHP 8.3+ (Produksi PHP 8.5), Laravel 13 (`^13.17`), Laravel Fortify (`^1.37`) |
| **Frontend** | Livewire 4 (`^4.1`), Flux UI (`^2.13`), Livewire Blaze (`^1.0`), Tailwind CSS v4, Vite 8 |
| **Real-Time & QR** | Laravel Reverb (`^1.0`), Laravel Echo (`^2.6`), `pusher-js`, `bacon/bacon-qr-code` (`^3.1`) |
| **Database & Broker** | MariaDB (driver MySQL), Redis (`phpredis`) |
| **Quality Assurance** | Laravel Pint (`^1.27`), Larastan / PHPStan (`^3.9`), PHPUnit (`^12.5`), GitHub Actions CI |
| **Produksi** | Altare.gg Sandbox (Ubuntu 26.04 LTS), Nginx, PHP-FPM, Supervisor, Cloudflare Tunnel (`cloudflared`) |

---

## Struktur Direktori

```text
petmarket/
├── app/
│   ├── Actions/Fortify/        # Aksi registrasi & reset sandi Fortify
│   ├── Http/
│   │   ├── Controllers/        # Controller inti, Buka Toko, API Payout Webhook, & Portal Tenant
│   │   └── Middleware/         # EnsureUserHasRole & SetTenantContext
│   ├── Mail/                   # TenantRegisteredMail, TenantApprovedMail, TenantSuspendedMail
│   ├── Models/                 # 28 model Eloquent + trait BelongsToTenant
│   ├── Modules/                # Modular Monolith Domain
│   │   ├── Admin/              # Dashboard, Tenant, Withdrawal, Setting, AuditLogger
│   │   ├── Catalog/            # PublicCatalogController, PublicCatalogQuery, menu-catalog
│   │   ├── Ordering/           # CartService, CheckoutService, PreOrderScheduler, TenantOrderController
│   │   ├── Payments/           # PaymentService, FakeQrisGateway, SettlePayment, PayoutGatewayService
│   │   ├── Reporting/          # Kerangka modul (scaffolding)
│   │   └── Shipping/           # Kerangka modul (scaffolding)
│   ├── Policies/               # ProductPolicy, TenantOrderPolicy, WithdrawalPolicy
│   └── Support/                # PortalRoutes, PlatformSettings, TenantContext, OpaqueToken
├── database/
│   ├── factories/              # Factory model untuk pengujian
│   ├── migrations/             # 20 file migrasi (37 tabel MariaDB)
│   └── seeders/                # DatabaseSeeder & DemoShopSeeder (idempoten)
├── deploy/                     # setup-server.sh, deploy.sh, Nginx, Supervisor, .env.production.example
├── docs/                       # Dokumentasi laporan akhir, deployment, & catatan fitur
├── routes/                     # web.php, customer.php, tenant.php, admin.php, api.php, console.php
└── tests/                      # 39 berkas pengujian Unit & Feature (163 tes, 940 assertion)
```

---

## Portal & Rute Utama

| Portal / Endpoint | Prefix / URL | Middleware Utama |
| :--- | :--- | :--- |
| Katalog Publik & Toko | `/`, `/toko/{shop}` | `web` |
| Checkout & Pelacakan Pesanan | `/toko/{shop}/checkout`, `/pesanan-saya`, `/pesanan/{order}` | `web`, `auth` *(checkout)* |
| Buka Toko Mandiri | `/buka-toko` | `web`, `auth`, `verified` |
| Portal Operator Tenant | `/tenant/{tenant:slug}/*` | `web`, `auth`, `verified`, `tenant`, `scopeBindings` |
| Portal Super Admin | `/admin/*` | `web`, `auth`, `verified`, `role:admin` |
| Webhook QRIS & Payout | `POST /webhooks/qris`, `POST /api/webhooks/payout` | Signature HMAC-SHA256 / `X-Callback-Token` |
| Health Check | `GET /up` | Publik |

---

## Instalasi Lokal

### Prasyarat
- **PHP >= 8.3** dengan ekstensi `pdo_mysql`, `redis` (`phpredis`), `mbstring`, `xml`, `bcmath`, `curl`, `zip`, `intl`, `gd`
- **Composer v2**
- **Node.js >= 20 / 22 LTS** & `npm`
- **MariaDB / MySQL** dan **Redis** berjalan di lokal

### Langkah Setup

```bash
# 1. Clone repositori
git clone https://github.com/fashihunnajib/petmarket.git
cd petmarket

# 2. Jalankan setup awal (composer install, salin .env, key:generate, migrate, npm install & build)
composer setup
```

Sesuaikan koneksi database MariaDB dan Redis pada berkas `.env` lokal Anda, lalu jalankan:

```bash
# 3. Jalankan migrasi dan isi data demo
php artisan migrate --seed

# 4. Buat symlink storage publik untuk foto produk
php artisan storage:link

# 5. Jalankan server pengembangan (PHP, Queue, Reverb, Vite)
composer dev
```

Aplikasi lokal dapat diakses di `http://localhost:8000`.

---

## Akun Demo Lokal (Seeder)

Menjalankan `php artisan db:seed` (`DatabaseSeeder` + `DemoShopSeeder`) membuat **3 toko demo** (*PetMarket Demo Shop* `/toko/demo`, *Paw Care & Pets* `/toko/paw-care`, *Petonar Pet Shop* `/toko/petonar`) beserta akun pengembangan lokal berikut:

| Peran | Email | Password Lokal | Akses Tujuan |
| :--- | :--- | :--- | :--- |
| Super Admin | `admin@petmarket.test` | `password` | `/admin/dashboard` |
| Operator Tenant | `tenant@petmarket.test` | `password` | `/tenant/demo/dashboard` |
| Operator Tenant | `petonar@petmarket.test` | `password` | `/tenant/petonar/dashboard` |
| Pengguna Uji | `test@example.com` | `password` | `/` (Katalog & Buka Toko) |

> **Catatan Keamanan**: Kata sandi `password` hanya berlaku untuk lingkungan pengembangan lokal (`DatabaseSeeder`). Pada server produksi, kata sandi akun demo telah diganti dan tidak disimpan di repositori publik.

---

## Pengujian & Quality Gate

Pastikan database uji `petmarket_test` (lihat `phpunit.xml` & `.env.testing`) dan layanan MariaDB lokal aktif sebelum menjalankan *test suite*.

```bash
# Bersihkan cache rute/konfigurasi jika sebelumnya pernah menjalankan artisan optimize
php artisan optimize:clear

# Jalankan seluruh quality gate (config:clear, Laravel Pint, PHPStan/Larastan, PHPUnit)
composer test
```

Perintah terpisah yang tersedia:
- `composer lint` / `composer lint:check` — Pemeriksaan & perbaikan gaya kode dengan **Laravel Pint**.
- `composer types:check` — Analisis statis dengan **PHPStan / Larastan**.
- `php artisan test` — Menjalankan rangkaian **PHPUnit**.

Hasil verifikasi terakhir (14 Desember 2026) — selaras dengan GitHub Actions CI (`.github/workflows/tests.yml`):
- **Laravel Pint**: Lulus (`passed`)
- **PHPStan / Larastan**: Lulus (`0 errors`)
- **PHPUnit**: **163/163 tes lulus, 940 assertion** (~10,9 detik) pada 39 berkas uji.

---

## Deployment Produksi

PetMarket di-deploy di **Altare.gg Sandbox (Ubuntu 26.04 LTS, Region Singapura)** dan diekspos melalui **Cloudflare Zero Trust Tunnel (`cloudflared`)** ke **`https://petmarket.grapplecore.my.id`** tanpa membuka port masuk publik pada server:

- **Nginx (`127.0.0.1:80`, loopback-only)** meneruskan permintaan PHP ke **PHP-FPM 8.5** dan upgrade WebSocket `/app/` ke **Laravel Reverb (`127.0.0.1:8080`)**.
- **MariaDB (`127.0.0.1:3306`)** dan **Redis (`127.0.0.1:6379` dengan `requirepass`)** hanya mengikat antarmuka lokal.
- **Supervisor** menjaga 3 layanan latar belakang: `petmarket-worker` (2 proses `queue:work redis`), `petmarket-reverb`, dan `petmarket-scheduler` (`schedule:work` tiap menit).

Otomasi server tersedia di direktori `deploy/`:
- Provisioning awal (9 tahap): `deploy/setup-server.sh`
- Redeploy pembaruan dari branch `main` (5 tahap):
  ```bash
  bash /var/www/petmarket/deploy/deploy.sh
  ```

Lihat panduan langkah demi langkah lengkap pada [docs/deployment-altare.md](docs/deployment-altare.md).

---

## Batasan & Status Pengembangan

- **Pembayaran QRIS & Payout Mode Sandbox**: `FakeQrisGateway` dan `PayoutGatewayService` (driver `sandbox`) digunakan untuk simulasi pembayaran dan pencairan dana tanpa perpindahan uang perbankan nyata (siap dihubungkan ke penyedia produksi via konfigurasi `.env`).
- **Geo-Fencing Sisi Pembeli & Logistik Kurir Ganda**: Skema basis data koordinat/radius dan model `OrderDelivery` telah disiapkan; kalkulasi jarak otomatis (*Haversine*) untuk menolak *checkout* hewan hidup di luar radius serta pemisahan kurir toko vs ekspedisi reguler nasional direncanakan pada iterasi berikutnya.
- **Atribut Barang & Modul Kerangka**: Form tambah/ubah produk tenant saat ini menampung atribut spesifik `product_animals` (atribut `product_goods` baru tersedia pada skema DB dan seeder). Modul `Shipping` dan `Reporting` saat ini berada pada tahap kerangka modul (*scaffolding*).

---

## Tim Pengembang

Proyek ini dikembangkan untuk memenuhi tugas akhir mata kuliah **Praktikum Pemrograman Web Lanjut** — Program Studi **Teknologi Rekayasa Perangkat Lunak (TRPL)**, Kelas E Semester 3, **Politeknik Negeri Banyuwangi** (2026), di bawah bimbingan **Devit Suwardiyanto, S.Si., M.T.**

| Nama Lengkap | NIM | Fokus Kontribusi |
| :--- | :--- | :--- |
| **Ahmad Fashihun Najib** | `362558302002` | Arsitektur Modular Monolith, Skema Basis Data & Seeder, Isolasi Multi-Tenant, Pembayaran QRIS/Webhook/Split Settlement & Ledger, Pengujian, Deployment Produksi |
| **Faturrachman Wiguna** | `362558302078` | Portal Super Admin, Portal Operator Tenant (Dashboard, Produk, Lokasi, Pesanan, Saldo, Rekening, Withdrawal & Payout Webhook), Buka Toko Mandiri & Email, Pembaruan UI |
| **Freza M. Akbar Azizi** | `362558302076` | Modul Ordering: Keranjang Belanja Lintas-Tenant, Checkout, Pengaturan Alamat & Pengiriman, UI Keranjang/Checkout |
| **Stephanus Kurnia Lesmana** | `362558302075` | Modul Catalog Publik Multi-Tenant, Autentikasi Customer & Sesi Keranjang, Perbaikan CI & Foundation Test |

---

## Lisensi

Proyek ini dirilis di bawah lisensi **MIT** (mengacu pada `composer.json`).
