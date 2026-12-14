# RANCANG BANGUN SISTEM MARKETPLACE MULTI-TENANT PETMARKET

**Laporan Akhir Proyek Mata Kuliah Praktikum Pemrograman Web Lanjut**

- **Dosen Pengampu**: Devit Suwardiyanto, S.Si., M.T.
- **Program Studi**: Teknologi Rekayasa Perangkat Lunak (TRPL) — Kelas E, Semester 3
- **Institusi**: Politeknik Negeri Banyuwangi (Jl. Raya Jember KM 13, Labanasem, Kabat, Banyuwangi)
- **Tahun**: 2026
- **Link Web Produksi**: <https://petmarket.grapplecore.my.id>
- **Repositori GitHub**: <https://github.com/fashihunnajib/petmarket>

### Disusun Oleh

| No | Nama Lengkap | NIM | Peran Utama |
| :-: | :--- | :--- | :--- |
| 1 | Ahmad Fashihun Najib | 362558302002 | Arsitektur Modular, Basis Data, Isolasi Multi-Tenant, Pembayaran QRIS & Settlement, Deployment |
| 2 | Faturrachman Wiguna | 362558302078 | Portal Admin, Portal Tenant, Buka Toko Mandiri, Withdrawal & Payout, Pembaruan UI |
| 3 | Freza M. Akbar Azizi | 362558302076 | Modul Ordering: Keranjang Belanja, Checkout Lintas-Tenant, Pengaturan Alamat |
| 4 | Stephanus Kurnia Lesmana | 362558302075 | Modul Catalog Publik Multi-Tenant, Autentikasi Customer & Sesi Keranjang |

---

## Kata Pengantar

Puji syukur ke hadirat Tuhan Yang Maha Esa atas rahmat dan karunia-Nya sehingga laporan akhir proyek berjudul **"Rancang Bangun Sistem Marketplace Multi-Tenant PetMarket"** untuk memenuhi mata kuliah Praktikum Pemrograman Web Lanjut dapat diselesaikan dengan baik.

Aplikasi **PetMarket** dirancang sebagai platform *e-commerce* berbasis arsitektur *multi-tenant* yang mempertemukan pelanggan dengan berbagai toko hewan peliharaan (*pet shop*) secara terisolasi, dilengkapi katalog terstruktur untuk hewan peliharaan dan perlengkapan perawatan, keranjang lintas-toko, pembayaran QRIS dinamis dengan pemecahan dana (*split settlement*) berbasis buku besar (*append-only ledger*), manajemen penarikan saldo tenant, serta telah di-deploy secara publik melalui infrastruktur Altare.gg Sandbox dan Cloudflare Tunnel pada alamat `https://petmarket.grapplecore.my.id`.

Tim mengucapkan terima kasih kepada Bapak **Devit Suwardiyanto, S.Si., M.T.** selaku dosen pengampu mata kuliah Praktikum Pemrograman Web Lanjut serta seluruh rekan kelas E TRPL atas masukan selama proses pengembangan dan pengujian. Kritik serta saran membangun sangat kami harapkan untuk pengembangan sistem selanjutnya.

Banyuwangi, Desember 2026

**Tim Pengembang PetMarket**

---

## Daftar Isi

- [BAB 1 PENDAHULUAN](#bab-1-pendahuluan)
  - [1.1 Latar Belakang](#11-latar-belakang)
  - [1.2 Rumusan Masalah](#12-rumusan-masalah)
  - [1.3 Tujuan](#13-tujuan)
  - [1.4 Ruang Lingkup dan Batasan Sistem](#14-ruang-lingkup-dan-batasan-sistem)
  - [1.5 Manfaat](#15-manfaat)
  - [1.6 Metode Pengembangan dan Kolaborasi Tim](#16-metode-pengembangan-dan-kolaborasi-tim)
  - [1.7 Sistematika Penulisan](#17-sistematika-penulisan)
- [BAB 2 ANALISIS KEBUTUHAN SISTEM](#bab-2-analisis-kebutuhan-sistem)
  - [2.1 Gambaran Umum PetMarket](#21-gambaran-umum-petmarket)
  - [2.2 Peran Pengguna](#22-peran-pengguna)
  - [2.3 Ringkasan Kebutuhan Fungsional (SRS ISO/IEC/IEEE 29148:2018)](#23-ringkasan-kebutuhan-fungsional-srs-isoiecieee-291482018)
  - [2.4 Kebutuhan Non-Fungsional](#24-kebutuhan-non-fungsional)
- [BAB 3 PERANCANGAN SISTEM](#bab-3-perancangan-sistem)
  - [3.1 Arsitektur Aplikasi dan Teknologi yang Digunakan](#31-arsitektur-aplikasi-dan-teknologi-yang-digunakan)
  - [3.2 Alur Sistem Utama](#32-alur-sistem-utama)
  - [3.3 Perancangan Basis Data](#33-perancangan-basis-data)
  - [3.4 Perancangan Keamanan dan Struktur Hak Akses](#34-perancangan-keamanan-dan-struktur-hak-akses)
- [BAB 4 IMPLEMENTASI, DEPLOYMENT, DAN PENGUJIAN](#bab-4-implementasi-deployment-dan-pengujian)
  - [4.1 Pembagian Tugas Anggota Tim](#41-pembagian-tugas-anggota-tim)
  - [4.2 Pemetaan Kebutuhan Fungsional (FR) terhadap Implementasi](#42-pemetaan-kebutuhan-fungsional-fr-terhadap-implementasi)
  - [4.3 Implementasi Fitur per Anggota](#43-implementasi-fitur-per-anggota)
  - [4.4 Deployment dan Infrastruktur Produksi](#44-deployment-dan-infrastruktur-produksi)
  - [4.5 Pengujian Sistem](#45-pengujian-sistem)
  - [4.6 Kendala Pengembangan, Deployment, dan Solusinya](#46-kendala-pengembangan-deployment-dan-solusinya)
  - [4.7 Rekap Kontribusi Tim](#47-rekap-kontribusi-tim)
- [BAB 5 PENUTUP](#bab-5-penutup)
  - [5.1 Kesimpulan](#51-kesimpulan)
  - [5.2 Keterbatasan Sistem](#52-keterbatasan-sistem)
  - [5.3 Saran Pengembangan](#53-saran-pengembangan)
- [Daftar Pustaka](#daftar-pustaka)
- [Lampiran](#lampiran)

---

## BAB 1 PENDAHULUAN

### 1.1 Latar Belakang

Pertumbuhan minat masyarakat terhadap pemeliharaan hewan hias dan peliharaan rumah tangga turut meningkatkan permintaan akan hewan sehat, pakan, vitamin, serta aksesoris perawatan. Namun, transaksi jual beli hewan peliharaan dan perlengkapan *pet shop* di tingkat lokal masih banyak dilakukan secara tersebar melalui media sosial maupun grup percakapan yang tidak terstruktur. Kondisi tersebut menimbulkan beberapa permasalahan: informasi spesifikasi hewan (seperti ras, usia, jenis kelamin, status vaksinasi, dan riwayat kesehatan) tidak seragam, pencatatan stok dan pesanan rentan keliru, pembayaran lintas toko tidak terpusat, serta belum adanya transparansi perhitungan komisi dan pencairan saldo bagi pemilik toko.

Untuk mengatasi permasalahan tersebut, dikembangkan **PetMarket**, sebuah aplikasi web *marketplace* berarsitektur *multi-tenant* yang menghubungkan pelanggan dengan banyak *pet shop* (tenant) secara terisolasi dalam satu platform. Setiap tenant dapat mengelola katalog hewan dan barang, mengatur lokasi koordinat serta radius layanan, memantau pesanan masuk, dan mengajukan pencairan saldo. Di sisi lain, pelanggan dapat menelusuri katalog lintas toko, memasukkan produk dari beberapa tenant ke satu keranjang, melakukan *checkout* yang otomatis terpecah per toko, membayar melalui satu QRIS dinamis, dan melacak status pesanan secara *real-time*, sementara Super Admin mengawasi verifikasi toko, tarif platform, transaksi, dan pencairan dana.

### 1.2 Rumusan Masalah

1. Bagaimana merancang dan membangun arsitektur *marketplace multi-tenant* untuk jual beli hewan peliharaan dan perlengkapan yang mendukung tiga peran utama (Pelanggan, Operator Tenant, dan Super Admin) dengan isolasi data yang ketat antar-toko?
2. Bagaimana mengelola alur transaksi lintas-tenant mulai dari katalog produk, keranjang belanja, *checkout* terpisah per toko, pembayaran QRIS dinamis terpusat, *split settlement* berbasis *append-only ledger*, hingga penarikan saldo (*withdrawal*) tenant?
3. Bagaimana men-deploy aplikasi web PetMarket ke lingkungan produksi sehingga dapat diakses publik melalui HTTPS, mendukung komunikasi *real-time* WebSocket (`wss://`), dan menjaga proses latar belakang (*queue worker* dan *scheduler*) berjalan stabil?

### 1.3 Tujuan

1. Membangun aplikasi web **PetMarket** berbasis **Laravel 13** dan **Livewire 4** dengan pola **Modular Monolith** yang mengacu pada dokumen *Software Requirements Specification* (SRS) standar ISO/IEC/IEEE 29148:2018.
2. Mengimplementasikan mekanisme keamanan *multi-tenant* (`PortalRoutes`, `SetTenantContext`, *scoped route bindings*, *global scope*, serta *composite foreign key* basis data) dan integritas keuangan (*idempotency*, verifikasi HMAC webhook, serta *append-only ledger*).
3. Memverifikasi kualitas kode dan kebenaran fungsional melalui analisis statis (PHPStan/Larastan), pemeriksaan gaya kode (Laravel Pint), serta pengujian otomatis PHPUnit.
4. Melakukan *deployment* aplikasi ke server produksi **Altare.gg Sandbox (Ubuntu 26.04 LTS)** dengan eksposur aman melalui **Cloudflare Tunnel** pada tautan publik `https://petmarket.grapplecore.my.id`.

### 1.4 Ruang Lingkup dan Batasan Sistem

**Ruang Lingkup Sistem:**
- Autentikasi dan otorisasi berbasis peran (Pelanggan, Operator Tenant, Super Admin) menggunakan Laravel Fortify (termasuk verifikasi email, reset sandi, dan dukungan 2FA) serta alur pendaftaran **Buka Toko Mandiri** (`/buka-toko`).
- Katalog produk publik lintas-tenant (`/`, `/toko/{shop}`) dan manajemen produk per tenant (`/tenant/{slug}/products`) yang membedakan tipe hewan (`animal`) dan barang (`good`).
- Keranjang belanja lintas-tenant dengan seleksi item parsial, *checkout* yang otomatis memecah 1 `Order` induk menjadi 1..N `TenantOrder`, serta dukungan penjadwalan *pre-order*.
- Pembayaran QRIS dinamis (`FakeQrisGateway` + pembangkit gambar QR), webhook verifikasi ber-signature HMAC-SHA256, *split settlement* otomatis ke saldo tenant & alokasi platform, siaran *real-time* via Laravel Reverb, serta manajemen penarikan dana (*withdrawal*) tenant + webhook *payout*.
- Portal Super Admin untuk verifikasi/moderasi tenant (disertai email notifikasi), pengaturan tarif global (pajak, biaya layanan, komisi default, radius maksimal), manajemen/simulasi pembayaran QRIS, verifikasi pencairan dana, dan pencatatan *audit log*.

**Batasan yang Disengaja (*Deliberate Constraints*):**
1. **Payment Gateway & Payout Mode Sandbox**: Pembangkitan QRIS menggunakan `FakeQrisGateway` (format *payload* QRIS dinamis dan gambar QR nyata dengan `bacon/bacon-qr-code`, tetapi simulasi pembayaran dilakukan melalui tombol sandbox/admin tanpa perpindahan dana perbankan nyata). Pencairan dana (*payout*) juga berjalan pada driver `sandbox` (dengan kerangka integrasi Xendit siap diaktifkan melalui `.env`).
2. **Validasi Geo-Fencing Sisi Pembeli & Logistik Kurir Ganda**: Skema basis data dan model (`tenants.latitude/longitude/max_delivery_radius_km`, `users.latitude/longitude`, `order_deliveries.delivery_type/distance_km`) telah disiapkan, tetapi kalkulasi jarak otomatis (*Haversine*) untuk memblokir *checkout* hewan di luar radius serta penguncian opsi kurir toko vs ekspedisi reguler nasional belum diimplementasikan penuh pada tahap *checkout* aktif.
3. **Atribut Barang pada Form Tenant**: Basis data dan *seeder* sudah memisahkan tabel `product_animals` dan `product_goods`, namun antarmuka form tambah/ubah produk pada portal tenant saat ini baru menampung input atribut spesifik `product_animals`.
4. **Waktu Pemicu Split Settlement**: Pada implementasi aktual, *settlement* otomatis ke `tenant_balances.available_amount` dijalankan segera setelah webhook pembayaran QRIS terverifikasi lunas (bukan menahan dana sampai pembeli menekan tombol konfirmasi terima).
5. **Email Produksi & Modul Kerangka**: Di server produksi, `MAIL_MAILER` disetel default `log` (dapat dialihkan ke SMTP melalui `.env`). Modul `Shipping` dan `Reporting` saat ini berada pada tahap kerangka modul (*scaffolding*), sedangkan data pengiriman tercatat pada `order_deliveries` dan ringkasan KPI tersedia pada dashboard Admin & Tenant.

### 1.5 Manfaat

- **Bagi Pelanggan**: Mempermudah pencarian hewan peliharaan dan perlengkapan dari berbagai *pet shop* aktif dalam satu katalog, pembayaran terpusat via QRIS, dan pelacakan status pesanan yang transparan.
- **Bagi Pemilik Toko (Tenant)**: Menyediakan etalase digital terisolasi, pengelolaan stok dan pesanan terstruktur, pencatatan saldo bersih otomatis pasca-potongan komisi, serta mekanisme pencairan dana ke rekening bank yang terdokumentasi.
- **Bagi Pengelola Platform (Super Admin)**: Memberikan kendali terpusat atas kurasi toko, pengaturan tarif platform, pengawasan pembayaran/penarikan dana, serta rekam jejak audit (*audit trail*).
- **Bagi Tim Pengembang**: Memberikan pengalaman langsung membangun aplikasi *Modular Monolith* skala produksi secara kolaboratif menggunakan GitHub Pull Request, CI otomatis, hingga *deployment* server Linux.

### 1.6 Metode Pengembangan dan Kolaborasi Tim

Pengembangan diawali dengan penyusunan dokumen **SRS** mengacu standar **ISO/IEC/IEEE 29148:2018** serta perancangan basis data awal (**ERD Fase 0**). Implementasi dijalankan secara iteratif dengan pembagian tanggung jawab berdasarkan domain modul (*Modular Monolith*) pada repositori GitHub `fashihunnajib/petmarket`:
- Setiap fitur dikerjakan pada *feature branch* terpisah dan digabungkan ke branch `main` melalui mekanisme **Pull Request** (tercatat 49 Pull Request tertutup/digabungkan hingga PR #49 dan 127 commit termasuk perbaikan akhir branch `feature/db`).
- Kualitas kode dijaga secara otomatis oleh *workflow* **GitHub Actions CI** (`.github/workflows/tests.yml`) yang menjalankan `composer ci:check` — mencakup **Laravel Pint** (*code style*), **PHPStan / Larastan** (*static analysis*), dan **PHPUnit** terhadap instance **MariaDB** nyata.

### 1.7 Sistematika Penulisan

- **Bab 1 Pendahuluan**: Memaparkan latar belakang, rumusan masalah, tujuan, ruang lingkup dan batasan sistem, manfaat, metode pengembangan, serta sistematika penulisan.
- **Bab 2 Analisis Kebutuhan Sistem**: Meringkas gambaran umum sistem, peran pengguna, 12 kebutuhan fungsional (FR), dan 4 kebutuhan non-fungsional (NFR) dari dokumen SRS.
- **Bab 3 Perancangan Sistem**: Menjelaskan arsitektur *Modular Monolith*, *tech stack*, 4 alur sistem utama, ERD Fase 0 beserta evolusi 6 tabel tambahan pada implementasi final, status entitas, serta matriks hak akses dan isolasi *multi-tenant*.
- **Bab 4 Implementasi, Deployment, dan Pengujian**: Memaparkan pembagian tugas 4 anggota, pemetaan FR terhadap implementasi, rincian implementasi per anggota, **subbab khusus Deployment & Infrastruktur Produksi** (termasuk link web aktif), hasil pengujian otomatis & fungsional, kendala beserta solusinya, serta rekap kontribusi tim.
- **Bab 5 Penutup**: Menyajikan kesimpulan, keterbatasan sistem, dan saran pengembangan lanjutan.

---

## BAB 2 ANALISIS KEBUTUHAN SISTEM

### 2.1 Gambaran Umum PetMarket

**PetMarket** adalah aplikasi web *marketplace multi-tenant* responsif yang dapat diakses melalui peramban desktop maupun seluler pada alamat `https://petmarket.grapplecore.my.id`. Sistem memisahkan antarmuka dan jalur akses ke dalam tiga portal utama — **Portal Pelanggan/Publik** (`/`, `/toko/{shop}`, `/pesanan*`), **Portal Operator Tenant** (`/tenant/{tenant:slug}/*`), dan **Portal Super Admin** (`/admin/*`) — dengan satu basis data bersama (*shared database*) yang dijaga isolasinya di tingkat aplikasi (`TenantContext`) dan tingkat basis data (*composite foreign key*). Spesifikasi kebutuhan lengkap tertuang pada dokumen SRS (Lampiran E).

### 2.2 Peran Pengguna

1. **Tamu dan Pelanggan (*Customer*)**: Menelusuri katalog produk lintas toko, mencari berdasarkan nama atau ras hewan, memfilter tipe/kategori/harga, mendaftar dan login akun, mengelola keranjang belanja lintas-tenant, melakukan *checkout* (termasuk *pre-order* terjadwal), membayar menggunakan QRIS dinamis, memantau riwayat dan status pesanan (`/pesanan-saya`, `/pesanan/{order}`), serta mengajukan pembukaan toko mandiri (`/buka-toko`).
2. **Operator Tenant (*Pet Shop*)**: Mengelola dashboard ringkasan KPI toko, melakukan CRUD produk hewan dan barang beserta unggah foto, menetapkan titik koordinat peta dan batas radius pengiriman (`/tenant/{slug}/location`), mengatur jam operasional serta *pre-order*, memproses perubahan status pesanan masuk, mengelola rekening bank terenkripsi, memantau saldo dan riwayat *ledger*, serta mengajukan penarikan dana (*withdrawal*).
3. **Super Admin (*Pengelola Platform*)**: Memantau dashboard statistik platform, meninjau dan memverifikasi pendaftaran tenant baru (mengaktifkan/menangguhkan toko disertai notifikasi email), mengelola data tenant, mengatur parameter global (pajak, biaya layanan, komisi default, batas radius), memantau dan mengelola transaksi pembayaran QRIS (`/admin/payments`), memverifikasi persetujuan/penolakan penarikan dana tenant (`/admin/withdrawals`), dan memelihara rekam jejak audit.

### 2.3 Ringkasan Kebutuhan Fungsional (SRS ISO/IEC/IEEE 29148:2018)

| Kode FR | Kelas Kebutuhan | Ringkasan Kebutuhan | Peran Utama |
| :--- | :--- | :--- | :--- |
| `FR-AUTH-01` | Autentikasi & Akun | Registrasi & kewajiban login pelanggan sebelum keranjang/checkout, disertai alamat & koordinat pengiriman | Pelanggan |
| `FR-AUTH-02` | Autentikasi & Akun | Registrasi & *onboarding* tenant baru dengan status awal nonaktif (`pending`), dilengkapi koordinat & radius | Pelanggan / Tenant |
| `FR-AUTH-03` | Autentikasi & Akun | Manajemen sesi akses berbasis peran (*role-based*) dan pengalihan ke dashboard sesuai role saat login | Semua Peran |
| `FR-CUS-01` | Pelanggan | Validasi lokasi & radius pembeli (*geo-fencing*) terhadap radius layanan tenant untuk produk hewan hidup | Pelanggan / Sistem |
| `FR-CUS-02` | Pelanggan | Penelusuran katalog berdasarkan kategori, harga, stok, jenis produk, informasi toko, jarak, dan peringatan hewan hidup | Pelanggan |
| `FR-CUS-03` | Pelanggan | Keranjang belanja lintas-tenant dan pemecahan pesanan (*checkout*) secara terpisah per tenant | Pelanggan |
| `FR-TEN-01` | Tenant | Pengaturan titik koordinat (*latitude/longitude*) toko dan batas maksimal radius layanan pengiriman (km) | Tenant |
| `FR-TEN-02` | Tenant | Manajemen katalog produk (CRUD & stok) dengan pemisahan atribut hewan hidup (`product_animals`) vs barang (`product_goods`) | Tenant |
| `FR-PAY-01` | Pembayaran | Pembangkitan QRIS dinamis per pesanan, verifikasi pembayaran, dan *split payment* otomatis ke tenant & komisi platform | Sistem / Pelanggan |
| `FR-LOG-01` | Logistik | Penyesuaian opsi kurir berdasarkan jenis produk (Kurir Toko/Titik Temu untuk hewan hidup; Ekspedisi Reguler untuk barang) | Sistem / Pelanggan |
| `FR-ORD-01` | Manajemen Pesanan | Pengelolaan siklus status pesanan terintegrasi dan pemicu pencairan saldo tenant setelah pesanan selesai | Tenant / Pelanggan |
| `FR-ADM-01` | Super Admin | Verifikasi pendaftaran & aktivasi/penangguhan tenant, pemantauan transaksi, serta verifikasi pencairan dana (*withdrawal*) | Super Admin |

### 2.4 Kebutuhan Non-Fungsional

| Kode NFR | Kategori | Spesifikasi Kebutuhan |
| :--- | :--- | :--- |
| `NFR-PER-01` | Kinerja (*Performance*) | Halaman katalog dan validasi jarak *geo-fencing* dimuat dalam waktu maksimal 3 detik pada kondisi jaringan standar. |
| `NFR-PER-02` | Kinerja & Keandalan | Pemrosesan webhook pembayaran dan pembaruan status transaksi selesai maksimal 5 detik serta bersifat *idempoten* (bebas pemrosesan ganda). |
| `NFR-SEC-01` | Keamanan & Isolasi | Penerapan RBAC dan `TenantContext` sehingga setiap tenant hanya dapat mengakses dan mengubah produk, pesanan, pembayaran, dan saldo miliknya sendiri. |
| `NFR-SEC-02` | Integritas Transaksi | Pembatasan akses transaksi pembayaran/penarikan dana sesuai peran dan pencatatan riwayat transaksi bersifat *append-only* untuk mencegah manipulasi. |

---

## BAB 3 PERANCANGAN SISTEM

### 3.1 Arsitektur Aplikasi dan Teknologi yang Digunakan

PetMarket menerapkan pola arsitektur **Modular Monolith** di atas framework **Laravel 13**. Seluruh domain bisnis dipisahkan ke dalam direktori `app/Modules/{Admin, Catalog, Ordering, Payments, Shipping, Reporting}` yang didaftarkan melalui `ModuleServiceProvider`. Setiap modul memiliki *ServiceProvider*, *Controller*, *Service*, komponen Livewire, *View*, dan definisi rute sendiri yang terikat pada pembungkus keamanan tunggal `App\Support\Routing\PortalRoutes`.

| Komponen | Teknologi / Versi Aktual | Fungsi |
| :--- | :--- | :--- |
| Framework Backend | Laravel 13 (`laravel/framework ^13.17`) | Inti aplikasi, routing, ORM Eloquent, queue, scheduler, broadcasting |
| Bahasa Pemrograman | PHP 8.3+ (Produksi: PHP 8.5) | Runtime sisi server |
| Antarmuka & Interaktivitas | Livewire 4 (`^4.1`), Flux UI (`^2.13.1`), Blaze (`^1.0`), Blade | Komponen reaktif sisi server, form checkout, keranjang, dan layar QRIS |
| Autentikasi | Laravel Fortify (`^1.37.2`), `@laravel/passkeys` | Registrasi, login, verifikasi email, reset password, dan 2FA |
| Styling & Asset Bundler | Tailwind CSS v4 (`^4.0.7`), Vite 8 (`^8.0.0`) | Desain antarmuka responsif *mobile-first* & kompilasi aset ter-hash |
| Real-Time WebSocket | Laravel Reverb (`^1.0`), Laravel Echo (`^2.6.1`), `pusher-js` | Pembaruan status verifikasi pembayaran secara *real-time* (`wss://`) |
| Pembangkit QR Code | `bacon/bacon-qr-code` (`^3.1`) | Generasi gambar QRIS dinamis berbasis payload standar |
| Basis Data Utama | MariaDB (driver MySQL) | Penyimpanan relasional 37 tabel dengan *composite foreign key* & *check constraint* |
| Cache, Session & Queue | Redis (`phpredis`) | Penyimpanan sesi, cache, dan antrean proses latar belakang |
| Server & Deployment | Altare.gg Sandbox (Ubuntu 26.04 LTS), Nginx, PHP-FPM, Supervisor, Cloudflare Tunnel (`cloudflared`) | Infrastruktur produksi, reverse proxy, TLS/HTTPS, dan penjaga proses |
| Quality Assurance & VCS | Git, GitHub, GitHub Actions, Laravel Pint, PHPStan/Larastan (`^3.9`), PHPUnit (`^12.5`) | Kontrol versi, CI otomatis, linting, analisis statis, dan pengujian |

```mermaid
flowchart TB
    subgraph UI["Lapisan Antarmuka (Blade + Livewire 4 + Flux UI + Tailwind v4 + Echo)"]
        C1["Browser Pelanggan (Desktop / Mobile)"]
        C2["Portal Operator Tenant (Pet Shop)"]
        C3["Portal Super Admin & Webhook Gateway"]
    end

    subgraph Security["Lapisan Routing & Keamanan Terpusat (PortalRoutes + Fortify)"]
        R1["Portal Customer: /, /toko/{shop}, /pesanan*"]
        R2["Portal Tenant: /tenant/{tenant:slug}/* (auth, verified, tenant, scopeBindings)"]
        R3["Portal Admin: /admin/* (auth, verified, role:admin)"]
        R4["Webhook: /webhooks/qris (HMAC) & /api/webhooks/payout (Token)"]
    end

    subgraph Modules["Modular Monolith Domain (app/Modules/*)"]
        M1["Catalog\nPublicCatalogQuery\nmenu-catalog"]
        M2["Ordering\nCartService\nCheckoutService"]
        M3["Payments\nPaymentService\nSettlePayment\nPayoutGateway"]
        M4["Admin\nTenantController\nWithdrawals\nAuditLogger"]
        M5["Shipping & Reporting*\n(Kerangka/Scaffolding)"]
    end

    subgraph Infra["Lapisan Data & Infrastruktur"]
        DB[("MariaDB\n37 Tabel + Composite FK")]
        RD[("Redis (phpredis)\nCache, Session, Queue")]
        RV["Laravel Reverb\nWebSocket Server"]
        ST["Public Storage\n/storage/products"]
    end

    C1 --> R1
    C2 --> R2
    C3 --> R3
    C3 --> R4
    Security --> Modules
    Modules --> DB
    Modules --> RD
    M3 --> RV
    M1 --> ST
```

### 3.2 Alur Sistem Utama

#### 3.2.1 Alur Registrasi, Login Role-Based, dan Buka Toko Mandiri (`/buka-toko`)

Pengguna baru mendaftar melalui formulir Laravel Fortify; sistem memvalidasi masukan dan menyimpan kata sandi menggunakan *hash* `bcrypt` (12 *rounds* pada produksi). Saat login, `LoginResponse` dan rute `/dashboard` mendeteksi peran pengguna (`admin` → `/admin/dashboard`, pemilik tenant aktif → `/tenant/{slug}/dashboard`, pelanggan biasa → `/`). Pelanggan yang sudah login dan terverifikasi dapat mengajukan pembukaan toko melalui `/buka-toko`. Sistem otomatis membuat entri tenant berstatus `pending`, menginisialisasi `tenant_balances` (Rp0), menautkan `user_tenant_roles` (`owner`), dan mengirim surel `TenantRegisteredMail`. Setelah Super Admin meninjau dan mengaktifkan toko, status berubah menjadi `active` disertai surel `TenantApprovedMail`; jika ditangguhkan, status menjadi `suspended` disertai `TenantSuspendedMail`.

```mermaid
flowchart LR
    A["Daftar / Login (Fortify)"] --> B{"Valid &\nAkun Aktif?"}
    B -- "Tidak" --> B1["Tampilkan Pesan Validasi"]
    B -- "Ya" --> C{"Deteksi Role"}
    C -- "admin" --> D1["/admin/dashboard"]
    C -- "tenant aktif" --> D2["/tenant/{slug}/dashboard"]
    C -- "customer" --> D3["Beranda Katalog (/)"]
    D3 -- "Klik + Buka Toko" --> E["Form /buka-toko"]
    E --> F["Simpan Tenant pending\n+ TenantRegisteredMail"]
    F --> G{"Verifikasi\nSuper Admin"}
    G -- "Aktifkan" --> H1["Status active\n+ TenantApprovedMail"]
    G -- "Suspend" --> H2["Status suspended\n+ TenantSuspendedMail"]
```

#### 3.2.2 Alur Manajemen Katalog dan Keranjang Lintas-Tenant

Operator tenant mengelola produk hewan (`animal` + detail `product_animals`) maupun barang (`good`) disertai unggah foto ke disk `public` (`/storage/products`). Pada sisi pelanggan, `PublicCatalogQuery` hanya menampilkan produk dengan `is_available = true` dan `stock_qty > 0` yang berasal dari tenant berstatus `active` serta kategori aktif. Pelanggan dapat mencari berdasarkan nama produk atau ras hewan (`breed`), memfilter tipe, kategori, dan rentang harga. Saat pelanggan hendak memasukkan produk ke keranjang toko atau melanjutkan *checkout*, sistem memeriksa status login (`GuestCartCheckoutRestrictionTest`), lalu menyimpan item lintas-tenant pada `CartService` dengan dukungan pemilihan item parsial.

#### 3.2.3 Alur Checkout Lintas-Tenant, Pembayaran QRIS Dinamis, dan Split Settlement

Pada tahap *checkout*, pelanggan melengkapi nama, nomor WhatsApp, dan alamat pengiriman (atau memilih *pre-order* terjadwal). `CheckoutService` menjalankan transaksi basis data dengan *idempotency key* dan mengunci baris produk (`lockForUpdate`) secara terurut untuk mencegah *deadlock*, membentuk 1 `Order` induk dan memecahnya menjadi 1..N `TenantOrder` per toko lengkap dengan *snapshot* tarif pajak, biaya layanan, dan skema komisi. Selanjutnya `PaymentService` membangkitkan QRIS dinamis (masa berlaku 15 menit). Ketika pembayaran dikonfirmasi melalui webhook `POST /webhooks/qris`, `WebhookSignatureVerifier` memvalidasi *signature* HMAC-SHA256 atas *raw body*, `ProcessPaymentWebhook` mencegah pemrosesan ganda secara idempoten, dan `SettlePayment` memecah dana secara atomik ke `ledger_entries`, `payment_allocations`, `platform_ledger_entries` (invarian selisih Rp0), mengkredit `tenant_balances.available_amount`, mencatat `outbox_events`, serta menyiarkan event `PaymentVerified` via Laravel Reverb.

```mermaid
flowchart LR
    C1["CheckoutService\n(Idempotency + lockForUpdate)"] --> C2["1 Order Induk →\nN TenantOrder"]
    C2 --> C3["PaymentService\nGenerate QRIS (15 mnt)"]
    C3 --> C4["POST /webhooks/qris\n(HMAC-SHA256)"]
    C4 --> C5{"Signature Valid\n& Event Baru?"}
    C5 -- "Tidak" --> C5x["401 Invalid / 200 Replay"]
    C5 -- "Ya" --> C6["Update Order & Payment = paid\nTenantOrder → new_order"]
    C6 --> C7["SettlePayment\nAppend-Only Ledger & Split Rp0\nKredit tenant_balances"]
    C7 --> C8["Outbox + Broadcast\nPaymentVerified (Reverb)"]
```

#### 3.2.4 Alur Manajemen Pesanan Tenant, Penarikan Dana (*Withdrawal*), dan Pengawasan Admin

Operator tenant memproses pesanan melalui `TenantOrderController` (`new_order` → `processing` → `in_transit` → `completed`, atau `cancelled`). Transisi ke `processing` memotong stok secara idempoten di `product_stock_movements` (`type = sale`), sedangkan pembatalan mengembalikan stok secara otomatis (`type = restock`). Untuk pencairan pendapatan, tenant mendaftarkan rekening bank terenkripsi (`Crypt::encryptString`) dan mengajukan penarikan minimal Rp50.000; sistem memindahkan nominal dari `available_amount` ke `held_amount`, memasang `active_tenant_lock` agar hanya satu pengajuan aktif berjalan per toko, dan menulis entri `hold` di `ledger_entries`. Super Admin menyetujui penarikan melalui `PayoutGatewayService` (berubah menjadi `processing` lalu `paid` pasca-webhook `POST /api/webhooks/payout` dengan validasi `X-Callback-Token`), atau menolaknya sehingga saldo `held_amount` dikembalikan ke `available_amount` dengan entri ledger `release`.

### 3.3 Perancangan Basis Data

#### 3.3.1 ERD Perancangan Awal (Fase 0)

Perancangan awal basis data terdiri atas **22 tabel inti** yang divisualisasikan pada berkas resmi `petmarket_ERD.pdf` (Halaman 1 — seluruh entitas tenant, katalog, pesanan, pengiriman, pembayaran, penarikan dana, ledger, dan audit dengan *composite foreign key* `(tenant_id, ...)` untuk menegakkan isolasi lintas-tenant di level mesin basis data).

> **Catatan Visual**: Pada dokumen laporan versi Word (`docs/LAPORAN_AKHIR_PETMARKET.docx`), gambar resolusi tinggi Halaman 1 `petmarket_ERD.pdf` disisipkan langsung pada bagian ini.

#### 3.3.2 Evolusi Skema Basis Data pada Implementasi Final

Selama iterasi pengembangan (Oktober–Desember 2026), skema basis data mengalami evolusi terukur dari 22 tabel inti pada ERD Fase 0 menjadi **37 tabel** pada migrasi final (28 tabel domain bisnis + 9 tabel infrastruktur Laravel/Fortify/Passkeys):

1. **Penambahan 6 Tabel Domain Baru**:
   - `orders` *(migrasi `2026_10_22_000110`)*: Menjadi tabel pesanan induk lintas-tenant yang menyatukan 1 pembayaran QRIS (`payments.order_id`) untuk banyak `tenant_orders` sekaligus — menyempurnakan ERD awal di mana `payments` sebelumnya langsung merujuk `tenant_order_id`.
   - `customer_sessions` *(migrasi `2026_11_15_085216` & `2026_11_16_061847`)*: Menyimpan sesi pelanggan dan muatan keranjang belanja lintas-toko yang tertaut dengan `user_id`.
   - `settings` *(migrasi `2026_10_22_000107`)*: Menyimpan parameter global platform (tarif pajak, biaya layanan, komisi default, dan radius pengiriman maksimal).
   - `bank_accounts` *(migrasi `2026_10_22_000108`)*: Tabel referensi rekening bank pendukung di samping `tenant_bank_accounts`.
   - `payment_allocations` *(migrasi `2026_12_03_000101`)*: Menyimpan rincian pemecahan dana (*split allocation*) per penerima (`tenant` vs `platform`) beserta *snapshot* tarif komisi, pajak, biaya layanan, dan selisih pembulatan.
   - `platform_ledger_entries` *(migrasi `2026_12_03_000101`)*: Buku besar *append-only* khusus pencatatan hak pendapatan platform (komisi, pajak, biaya layanan, dan pembulatan).
2. **Koreksi Tipe Kolom dari Desain Awal**: Pada gambar `petmarket_ERD.pdf`, kolom `users.email` dan `users.password_hash` tertulis `varchar(20)`, sedangkan pada implementasi migrasi Laravel digunakan `email varchar(255)` dan `password varchar(255)` disertai kolom Fortify 2FA (`two_factor_secret`, `two_factor_recovery_codes`, `two_factor_confirmed_at`) serta tabel `passkeys`.

#### 3.3.3 Daftar Tabel Basis Data Final

| Domain | Nama Tabel | Fungsi Utama |
| :--- | :--- | :--- |
| **Tenancy & Akun** | `users`, `tenants`, `user_tenant_roles`, `tenant_balances`, `tenant_bank_accounts`, `bank_accounts`, `tenant_operating_hours`, `commission_schemes` | Manajemen akun pengguna, toko multi-tenant, peran operator/owner, saldo (`available`/`held`), rekening bank terenkripsi, jam operasional, dan riwayat tarif komisi |
| **Katalog** | `product_categories`, `products`, `product_animals`, `product_goods` | Kategori produk per toko, produk induk (`ENUM('animal','good')`), detail hewan peliharaan (ras, usia, gender, vaksinasi, berat, riwayat kesehatan), dan detail barang (berat gram, dimensi, tanggal kedaluwarsa) |
| **Pemesanan & Pengiriman** | `customer_sessions`, `orders`, `tenant_orders`, `order_items`, `product_stock_movements`, `order_deliveries` | Sesi & keranjang pelanggan, pesanan induk lintas-tenant, sub-pesanan per toko beserta *snapshot* biaya, item pesanan, mutasi stok idempoten (`sale`/`restock`), dan catatan pengiriman |
| **Pembayaran & Ledger** | `payments`, `payment_attempts`, `payment_events`, `payment_allocations`, `ledger_entries`, `platform_ledger_entries`, `withdrawals` | Transaksi pembayaran QRIS, upaya QR & kedaluwarsa, log event webhook idempoten, rincian *split allocation*, buku besar *append-only* tenant & platform, serta pengajuan penarikan saldo |
| **Async, Audit & Pengaturan** | `outbox_events`, `notification_deliveries`, `audit_logs`, `settings` | Pola *transactional outbox* untuk publikasi event, status pengiriman notifikasi, rekam jejak audit aksi sistem, dan konfigurasi tarif global |
| **Infrastruktur Laravel** | `password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `passkeys`, `migrations` | Pendukung inti framework Laravel, antrean *background job*, reset sandi, passkey, dan riwayat migrasi |

#### 3.3.4 Daftar Status Entitas Utama

| Entitas | Status Valid | Keterangan |
| :--- | :--- | :--- |
| **User** (`users.status`) | `active`, `suspended` | Hanya akun `active` yang diizinkan mengakses fitur terproteksi |
| **Tenant** (`tenants.status`) | `pending`, `active`, `suspended`, `inactive` | Toko baru masuk `pending`; hanya `active` yang tampil di katalog publik dan dapat mengakses portal tenant |
| **Order Induk** (`orders.status`) | `awaiting_payment`, `paid`, `cancelled`, `expired` | Status agregat pembayaran lintas-toko |
| **Sub-Pesanan Tenant** (`tenant_orders.status`) | `pending_payment`/`pending`, `scheduled`, `new_order`, `processing`, `in_transit`, `completed`, `cancelled`, `expired` | Siklus pemenuhan pesanan di masing-masing toko (termasuk `scheduled` untuk *pre-order* yang dirilis otomatis oleh *scheduler* tiap menit) |
| **Pembayaran** (`payments.status`) | `pending`, `paid`, `failed`, `expired`, `refunded` | Status gerbang pembayaran QRIS |
| **Penarikan Dana** (`withdrawals.status`) | `requested`/`pending`, `processing`, `approved`/`paid`, `rejected` | Siklus pencairan dana dari pengajuan hingga konfirmasi webhook *payout* |

### 3.4 Perancangan Keamanan dan Struktur Hak Akses

Keamanan lintas-peran dan isolasi *multi-tenant* ditegakkan secara berlapis melalui:
1. **Grup Rute Tunggal (`PortalRoutes`)**: Seluruh rute portal didefinisikan melalui `PortalRoutes::customer`, `PortalRoutes::tenant` (`middleware: web, auth, verified, tenant` + `scopeBindings()`), dan `PortalRoutes::admin` (`middleware: web, auth, verified, role:admin`).
2. **Isolasi Multi-Tenant 3 Lapis**: Middleware `SetTenantContext` memverifikasi keanggotaan pengguna pada `user_tenant_roles` dan status tenant `active` lalu mengisi `TenantContext`; *trait* `BelongsToTenant` menerapkan *global scope* otomatis pada model; dan *composite foreign key* `(tenant_id, ...)` di MariaDB menjadi pertahanan terakhir mencegah kebocoran referensi antar-toko.
3. **Otorisasi Policy & Keamanan Webhook**: Kebijakan `ProductPolicy`, `TenantOrderPolicy`, dan `WithdrawalPolicy` menjaga kepemilikan sumber daya. Endpoint webhook QRIS (`/webhooks/qris`) dilindungi verifikasi *signature* **HMAC-SHA256** (*fail-closed*), sedangkan webhook *payout* (`/api/webhooks/payout`) memvalidasi header `X-Callback-Token` dengan perbandingan aman `hash_equals`.

| Peran | Dapat Mengakses | Tidak Dapat Mengakses |
| :--- | :--- | :--- |
| **Tamu (Belum Login)** | Beranda katalog (`/`), etalase toko (`/toko/{shop}`), login & registrasi | Checkout, tambah keranjang toko, `/buka-toko`, portal tenant, portal admin |
| **Pelanggan (Login & Verified)** | Katalog, keranjang lintas-tenant, checkout, pembayaran QRIS, `/pesanan-saya`, `/pesanan/{order}`, `/buka-toko`, pengaturan profil | Portal tenant (sebelum toko aktif), portal admin |
| **Operator Tenant (Toko Aktif)** | Seluruh fitur pelanggan + `/tenant/{slug}/*` milik tokonya sendiri (dashboard, produk, lokasi, pengaturan, pesanan, saldo, rekening, *withdrawal*) | Portal tenant milik toko lain (403/404), portal admin (403) |
| **Super Admin** | Portal admin (`/admin/*`: dashboard, CRUD & verifikasi tenant, *withdrawals*, *payments*, *settings*) serta halaman publik | Data internal tenant di luar keanggotaan tanpa konteks eksplisit |

---

## BAB 4 IMPLEMENTASI, DEPLOYMENT, DAN PENGUJIAN

### 4.1 Pembagian Tugas Anggota Tim

| Anggota | Nama Lengkap & NIM | Cakupan Fitur / Modul Utama | Bukti PR / Commit |
| :-: | :--- | :--- | :--- |
| 1 | **Ahmad Fashihun Najib** (`362558302002`) | Fondasi Laravel 13 & Modular Monolith, Skema Basis Data & Seeder, Isolasi `TenantContext`, Modul Pembayaran QRIS Dinamis, Webhook Idempoten HMAC, Split Settlement/Ledger/Outbox, Pembatasan Checkout Anonim, Perbaikan ENUM `good` & Tambahan Feature Tests, serta Deployment Produksi (Altare.gg + Cloudflare Tunnel) | PR #15, #23, #35, #36, #41, #43, #47, #48, #49 (54 commits) |
| 2 | **Faturrachman Wiguna** (`362558302078`) | Portal Admin (Dashboard, CRUD & Verifikasi Tenant, Settings, Withdrawals), Portal Tenant (Dashboard KPI, CRUD Produk, Lokasi & Radius, Pengaturan Toko, Pesanan Tenant, Saldo & Rekening Bank, Penarikan Dana + Payout Webhook), Alur Buka Toko Mandiri & Notifikasi Email (`TenantRegisteredMail`, `TenantApprovedMail`, `TenantSuspendedMail`), Pembaruan UI | PR #12, #13, #14, #18, #20, #21, #22, #26, #27, #29, #33, #37, #39, #44, #45 (41 commits) |
| 3 | **Freza M. Akbar Azizi** (`362558302076`) | Modul Ordering: Fitur Keranjang Belanja (`CartService`, Livewire `cart`), Fitur Checkout Lintas-Tenant (`CheckoutService`, Livewire `checkout`), Pengaturan Alamat & Pengiriman, Pembaruan UI Keranjang/Checkout, Perbaikan PHPUnit & Lint | PR #19, #25, #28, #32, #34, #40, #42 (18 commits) |
| 4 | **Stephanus Kurnia Lesmana** (`362558302075`) | Modul Catalog: Katalog Produk Publik Multi-Tenant (`PublicCatalogController`, `PublicCatalogQuery`, `menu-catalog`), Autentikasi Pelanggan & Sesi Keranjang Tamu (`CustomerSession`), Perbaikan CI & Modular Foundation Test | PR #17, #31 (12 commits) |

### 4.2 Pemetaan Kebutuhan Fungsional (FR) terhadap Implementasi

Tabel berikut memetakan secara transparan seluruh 12 FR dan 4 NFR dari dokumen SRS terhadap kondisi implementasi aktual:

| Kode | Fitur / Kebutuhan SRS | Modul / Komponen | Lokasi Route / File | Status Pemenuhan |
| :--- | :--- | :--- | :--- | :--- |
| `FR-AUTH-01` | Registrasi, wajib login sebelum keranjang/checkout, alamat & koordinat profil | Fortify, Ordering | `/register`, `/login`, `/toko/{shop}/checkout` | **Sebagian** *(login, alamat, WA wajib saat checkout; koordinat profil pembeli belum diwajibkan)* |
| `FR-AUTH-02` | Pendaftaran tenant status awal nonaktif + koordinat & radius | Tenancy | `/buka-toko` (`TenantRegistrationController`) | **Sebagian** *(status awal `pending` + email aktif; koordinat/radius masih opsional di form awal, wajib di menu Lokasi)* |
| `FR-AUTH-03` | Redirect dashboard sesuai role saat login | Core Auth | `/dashboard`, `LoginResponse.php` | **Terpenuhi** |
| `FR-CUS-01` | Validasi lokasi & radius pembeli (*geo-fencing* hewan hidup) | Catalog / Ordering | Skema DB (`tenants`, `users`, `order_deliveries`) | **Belum Terpenuhi** *(kolom DB siap; logika kalkulasi jarak Haversine & penolakan checkout belum diimplementasi)* |
| `FR-CUS-02` | Katalog kategori/jarak, harga, stok, tipe produk, peringatan hewan hidup | Catalog | `/`, `/toko/{shop}`, `PublicCatalogQuery.php` | **Sebagian** *(pencarian, filter tipe/kategori/harga, stok & toko berjalan; filter jarak & banner peringatan hewan hidup belum tersedia)* |
| `FR-CUS-03` | Keranjang lintas-tenant & pemecahan checkout per toko | Ordering | `CartService.php`, `CheckoutService.php` | **Terpenuhi** |
| `FR-TEN-01` | Pengaturan titik koordinat toko & batas radius layanan (1–100 km) | Portal Tenant | `/tenant/{slug}/location` (`LocationController`) | **Terpenuhi** |
| `FR-TEN-02` | Manajemen produk hewan (`product_animals`) vs barang (`product_goods`) | Portal Tenant | `/tenant/{slug}/products` (`ProductController`) | **Sebagian** *(CRUD, foto, stok, `product_animals`, serta ENUM `animal`/`good` sudah konsisten; input atribut `product_goods` belum ada di form)* |
| `FR-PAY-01` | QRIS dinamis, verifikasi otomatis, dan *split payment* | Payments | `/pesanan/{order}`, `/webhooks/qris`, `SettlePayment` | **Terpenuhi (Mode Sandbox)** |
| `FR-LOG-01` | Penguncian kurir toko/ketemuan (hewan) vs ekspedisi reguler (barang) | Shipping / Ordering | `OrderDelivery.php` | **Belum Terpenuhi** *(model & helper tipe kurir tersedia; checkout aktif baru menyediakan mode `delivery`/`pickup`)* |
| `FR-ORD-01` | Siklus status pesanan terintegrasi & pemicu pencairan dana | Ordering / Payments | `/tenant/{slug}/orders`, `/pesanan/{order}` | **Sebagian** *(siklus status & mutasi stok idempoten lengkap; settlement otomatis saat QRIS lunas, belum ada tombol konfirmasi terima di sisi pembeli)* |
| `FR-ADM-01` | Verifikasi/aktivasi tenant, pantau transaksi, & verifikasi pencairan dana | Admin / Payments | `/admin/tenants`, `/admin/withdrawals`, `/admin/payments` | **Terpenuhi** |
| `NFR-PER-01` | Katalog & geo-fencing dimuat ≤ 3 detik | Catalog / Redis | `PublicCatalogQuery`, pagination + Redis | **Sebagian** *(katalog cepat dengan pagination & Redis; geo-fencing belum aktif)* |
| `NFR-PER-02` | Webhook pembayaran ≤ 5 detik & idempoten | Payments | `ProcessPaymentWebhook`, `WebhookSettlementTest` | **Terpenuhi** |
| `NFR-SEC-01` | RBAC & `TenantContext` isolasi antar-tenant | Core Security | `PortalRoutes`, `SetTenantContext`, `TenantIsolationTest` | **Terpenuhi** |
| `NFR-SEC-02` | Keamanan transaksi & riwayat *append-only* | Payments / Admin | `ledger_entries`, `platform_ledger_entries`, `audit_logs` | **Terpenuhi** |

### 4.3 Implementasi Fitur per Anggota

#### 4.3.1 Implementasi Anggota 1 — Ahmad Fashihun Najib (`362558302002`)

1. **Fondasi Modular Monolith & Skema Basis Data**: Menginisialisasi proyek Laravel 13, mengonfigurasi *pipeline* CI GitHub Actions (`Pint`, `Larastan`, `PHPUnit` + MariaDB), menyusun `ModuleServiceProvider` & `PortalRoutes`, serta mengimplementasikan seluruh migrasi basis data inti (`2026_08_16_000101`–`000106`, `2026_10_22_000110`, `2026_12_03_000101`), model Eloquent, *factory*, dan `DemoShopSeeder`.
2. **Isolasi Multi-Tenant (`TenantContext`)**: Mengimplementasikan middleware `SetTenantContext`, *trait* global scope `BelongsToTenant`, *scoped route bindings*, dan pengujian matriks isolasi (`TenantIsolationTest`, `DatabaseConstraintTest`).
3. **Pembayaran QRIS Dinamis, Webhook Idempoten & Split Settlement**: Membangun `PaymentService`, `FakeQrisGateway`, `QrisImage`, komponen Livewire `order-payment`, panel `AdminPaymentController` (`/admin/payments`), verifikasi HMAC-SHA256 (`WebhookSignatureVerifier`, `QrisWebhookController`), proses webhook idempoten (`ProcessPaymentWebhook`), dan mekanisme `SettlePayment` berbasis *append-only ledger* (`ledger_entries`, `payment_allocations`, `platform_ledger_entries`, `outbox_events`) lengkap dengan siaran real-time `PaymentVerified` via Laravel Reverb.
4. **Penegakan Login Checkout, Perbaikan ENUM & Deployment Produksi**: Menegakkan kewajiban autentikasi saat *checkout* (`GuestCartCheckoutRestrictionTest`), menyelaraskan tipe produk `'good'` pada portal tenant & seeder, menambah 5 *feature test* cakupan SRS pada branch `feature/db`, serta menyiapkan skrip dan dokumentasi *deployment* produksi di Altare.gg + Cloudflare Tunnel (`deploy/`, `docs/deployment-altare.md`).

#### 4.3.2 Implementasi Anggota 2 — Faturrachman Wiguna (`362558302078`)

1. **Portal Super Admin**: Membangun dashboard statistik (`/admin/dashboard`), manajemen tenant lengkap (`/admin/tenants` — CRUD, pencarian, detail, tombol instan aktifkan/suspend beserta pengiriman `TenantApprovedMail` & `TenantSuspendedMail`), pengaturan tarif global (`/admin/settings`), serta verifikasi penarikan dana (`/admin/withdrawals` — *approve*, *reject*, dan simulasi webhook *payout*).
2. **Portal Operator Tenant**: Mengintegrasikan Dashboard Tenant berbasis KPI nyata dari database (`/tenant/{slug}/dashboard`), CRUD produk dengan unggah foto dan spesifikasi hewan (`/tenant/{slug}/products`), pengaturan lokasi koordinat & radius pengiriman (`/tenant/{slug}/location`), pengaturan toko (`/tenant/{slug}/settings`), pengelolaan pesanan masuk dengan mutasi stok idempoten (`/tenant/{slug}/orders`), serta manajemen saldo, rekening bank terenkripsi, dan pengajuan penarikan dana (`/tenant/{slug}/balance`, `/tenant/{slug}/withdrawals`).
3. **Alur Buka Toko Mandiri & Pembaruan UI**: Membangun `TenantRegistrationController` (`/buka-toko`) dengan pengiriman email `TenantRegisteredMail`, integrasi `PayoutGatewayService` + `PayoutWebhookController` (`/api/webhooks/payout`), serta penyempurnaan antarmuka halaman beranda, login/register, dan panel admin.

#### 4.3.3 Implementasi Anggota 3 — Freza M. Akbar Azizi (`362558302076`)

1. **Keranjang Belanja Lintas-Tenant**: Mengembangkan `CartService`, DTO `CartLine`/`CartView`, serta komponen Livewire `ordering::cart` yang mendukung penambahan item dari berbagai toko, penyesuaian kuantitas, catatan item, dan centang item parsial untuk *checkout*.
2. **Alur Checkout & Pengelolaan Alamat**: Membangun `CheckoutService`, `CheckoutDetails`, komponen Livewire `ordering::checkout`, formulir simpan/ubah profil alamat pengiriman & WhatsApp pelanggan, serta pembaruan tampilan halaman keranjang dan *checkout*.
3. **Perbaikan Kualitas Kode**: Menangani penyesuaian kode agar lulus pemeriksaan *lint* Laravel Pint dan rangkaian pengujian PHPUnit.

#### 4.3.4 Implementasi Anggota 4 — Stephanus Kurnia Lesmana (`362558302075`)

1. **Katalog Produk Publik Multi-Tenant**: Mengimplementasikan `PublicCatalogController`, `PublicCatalogQuery`, komponen Livewire `public-catalog` dan `menu-catalog` yang mendukung pencarian nama/ras hewan, filter tipe (`animal`/`good`), filter kategori aktif, rentang harga, serta *pagination* yang menjaga parameter URL.
2. **Autentikasi Customer & Sesi Keranjang**: Mengimplementasikan mekanisme `CustomerSession` dan `ResolveCustomerSession` untuk menjembatani sesi pelanggan dengan keranjang belanja saat login, disertai perbaikan pengujian `ModularFoundationTest` dan pemeriksaan CI.

---

### 4.4 Deployment dan Infrastruktur Produksi

#### 4.4.1 Ringkasan Informasi Deployment dan Link Web Produksi

Aplikasi **PetMarket** telah berhasil di-deploy ke lingkungan produksi dan dapat diakses secara publik melalui informasi berikut:

| Komponen | Keterangan Produksi |
| :--- | :--- |
| **Link Web Produksi (Live)** | **<https://petmarket.grapplecore.my.id>** |
| **Repositori Source Code** | <https://github.com/fashihunnajib/petmarket> |
| **Platform Server / Hosting** | **Altare.gg Sandbox** — Linux **Ubuntu 26.04 LTS** (Region Singapura) |
| **Domain, DNS & SSL/TLS** | **Cloudflare Edge** (Subdomain CNAME `petmarket.grapplecore.my.id`, HTTPS otomatis tanpa mengganggu root domain `grapplecore.my.id`) |
| **Mekanisme Eksposur Publik** | **Cloudflare Zero Trust Tunnel (`cloudflared`)** meneruskan trafik HTTPS & WebSocket (`wss://`) ke `http://127.0.0.1:80` tanpa membuka port publik pada server |
| **Web Server & Runtime PHP** | **Nginx** (`127.0.0.1:80`, *loopback-only*) + **PHP-FPM 8.5** |
| **Basis Data & Cache/Queue** | **MariaDB** (`127.0.0.1:3306`) & **Redis** (`127.0.0.1:6379` via ekstensi `phpredis` dengan autentikasi `requirepass`) |
| **WebSocket Real-Time** | **Laravel Reverb** (`127.0.0.1:8080`, diakses publik via `wss://petmarket.grapplecore.my.id/app/...`) |
| **Manajer Proses Latar Belakang** | **Supervisor** mengelola 3 program: `petmarket-worker` (2 proses `queue:work redis`), `petmarket-reverb`, dan `petmarket-scheduler` (`schedule:work` tiap menit) |

#### 4.4.2 Arsitektur Deployment Produksi

```mermaid
flowchart LR
    User["Pengguna Publik\n(Desktop / Mobile)"] -->|"HTTPS :443 & WSS"| CF["Cloudflare Edge\nDNS + SSL/TLS + WebSockets\npetmarket.grapplecore.my.id"]
    CF -->|"Cloudflare Tunnel\n(cloudflared)"| Nginx["Nginx Reverse Proxy\n127.0.0.1:80 (Loopback)"]

    subgraph Altare["Altare.gg Sandbox — Ubuntu 26.04 LTS (Region Singapura)"]
        Nginx -->|"FastCGI"| PHP["PHP-FPM 8.5\nLaravel 13 + Livewire 4\n/var/www/petmarket"]
        Nginx -->|"/app/ Upgrade WS"| Reverb["Laravel Reverb\n127.0.0.1:8080"]
        PHP --> DB[("MariaDB\n127.0.0.1:3306")]
        PHP --> Redis[("Redis (phpredis)\n127.0.0.1:6379")]
        Sup["Supervisor"] -.-> W1["petmarket-worker (x2)"]
        Sup -.-> Reverb
        Sup -.-> S1["petmarket-scheduler"]
        W1 --> DB
        W1 --> Redis
        S1 --> DB
    end
```

Keunggulan keamanan arsitektur di atas:
- **Zero Public Inbound Port**: Nginx hanya *listen* pada alamat *loopback* `127.0.0.1:80` sehingga *header* `X-Forwarded-*` tidak dapat dipalsukan langsung dari internet, sementara `bootstrap/app.php` mengonfigurasi `$middleware->trustProxies(at: '*')` dan `SESSION_SECURE_COOKIE=true` agar tautan dan cookie selalu terenkripsi HTTPS.
- **Hardening Layanan**: MariaDB dan Redis hanya mengikat antarmuka lokal (`127.0.0.1`) dengan kata sandi acak khusus produksi; Nginx menyembunyikan versi server (`server_tokens off`), memblokir berkas tersembunyi (`/\.(?!well-known).*`), menambahkan *security headers* (`X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`), dan membatasi ukuran unggah `16M`.

#### 4.4.3 Proses Otomasi Provisioning dan Redeploy

Proses instalasi dan pembaruan server diotomasi menggunakan dua skrip *shell* pada direktori `deploy/`:
1. **Provisioning Awal (`deploy/setup-server.sh` — 9 Tahapan Otomatis)**:
   - Memeriksa arsitektur CPU (`amd64`/`arm64`) dan ketersediaan `systemd` vs non-`systemd`.
   - Memasang Nginx, MariaDB, Redis, Supervisor, PHP 8.5 beserta ekstensi (`fpm`, `mysql`, `redis`, `mbstring`, `xml`, `bcmath`, `curl`, `zip`, `intl`, `gd`), Composer v2, Node.js 22 LTS, dan `cloudflared`.
   - Mengonfigurasi limit unggah PHP-FPM (`16M`), membuat database & user MariaDB khusus `petmarket` (termasuk mekanisme *fallback* `mariadbd --bootstrap` untuk menangani autentikasi `unix_socket` sandbox), dan mengamankan Redis (`requirepass`).
   - Mengkloning repositori ke `/var/www/petmarket`, membangkitkan `.env` produksi berisi *secret* acak (sebelum proses *build* Vite agar variabel `VITE_REVERB_*` ikut ter-bundle pada aset frontend).
   - Menjalankan `composer install --no-dev`, `npm ci && npm run build`, `php artisan storage:link`, `migrate --force`, `db:seed --force`, dan `php artisan optimize`.
   - Memasang konfigurasi `nginx-petmarket.conf`, `supervisor-petmarket.conf`, dan mengaktifkan layanan `cloudflared`.
2. **Redeploy Pembaruan Kode (`deploy/deploy.sh` — 5 Tahapan Otomatis)**:
   - Menarik pembaruan dari branch `main` (`git pull --ff-only`), memasang dependensi & *build* ulang aset Vite, mengatur kepemilikan `www-data`, menjalankan `migrate --force` & `optimize`, lalu me-restart `queue`, `reverb`, serta me-reload `php-fpm`.

#### 4.4.4 Daftar Verifikasi Deployment Produksi

| Aspek Verifikasi | Metode / Endpoint | Kriteria Keberhasilan |
| :--- | :--- | :--- |
| Kesehatan Aplikasi | `GET https://petmarket.grapplecore.my.id/up` | Mengembalikan HTTP `200 OK` |
| Sertifikat HTTPS & Aset | Akses halaman utama & DevTools Console | Gembok HTTPS valid, aset `/build/*` termuat tanpa galat *Mixed Content* |
| Isolasi Root Domain | Akses `https://grapplecore.my.id` | Root domain tetap berjalan normal dan tidak terpengaruh subdomain `petmarket` |
| Koneksi WebSocket Reverb | DevTools Network (filter WS) | Koneksi `wss://petmarket.grapplecore.my.id/app/...` berstatus `101 Switching Protocols` |
| Layanan Latar Belakang | `supervisorctl status` & `redis-cli ping` | `petmarket-worker_00`, `petmarket-worker_01`, `petmarket-reverb`, `petmarket-scheduler` berstatus `RUNNING`; Redis menjawab `PONG` |
| Unggah Media Publik | Unggah foto produk di portal tenant | Gambar tersimpan di `storage/app/public/products` dan tampil di `/storage/products/...` |

---

### 4.5 Pengujian Sistem

#### 4.5.1 Pengujian Otomatis dan Quality Gate CI

Pengujian otomatis dijalankan pada **14 Desember 2026** melalui perintah tunggal `composer test` (yang selaras dengan *pipeline* `.github/workflows/tests.yml`) terhadap basis data MariaDB/MySQL uji (`petmarket_test`). Hasil eksekusi aktual adalah sebagai berikut:

| Tahap Pemeriksaan | Perintah | Hasil | Rincian |
| :--- | :--- | :---: | :--- |
| Pembersihan Cache Konfigurasi | `php artisan config:clear` | **Lulus** | Cache konfigurasi dibersihkan sebelum tes |
| Pemeriksaan Gaya Kode | `composer lint:check` (Laravel Pint) | **Lulus** | Seluruh berkas PHP sesuai standar PSR/Laravel |
| Analisis Statis Tipe | `composer types:check` (PHPStan / Larastan) | **Lulus** | **0 error** pada seluruh kode `app/` & `tests/` |
| Pengujian Unit & Feature | `php artisan test` (PHPUnit 12.5) | **Lulus (100%)** | **163/163 tes lulus**, **940 assertion**, durasi **10,93 detik** (39 berkas uji) |

Cakupan utama 39 berkas pengujian PHPUnit meliputi:
- **Autentikasi & Pengaturan** (`AuthenticationTest`, `RegistrationTest`, `EmailVerificationTest`, `PasswordResetTest`, `PasswordConfirmationTest`, `TwoFactorChallengeTest`, `ProfileUpdateTest`, `SecurityTest`, `UserRoleTest`).
- **Arsitektur, Basis Data & Isolasi Multi-Tenant** (`ModularFoundationTest`, `ModuleConventionTest`, `DatabaseConstraintTest`, `TenantIsolationTest`, `DeploymentReadinessTest`, `TrustedProxyTest`).
- **Katalog, Onboarding & Portal Tenant** (`TenantProductTypeTest`, `TenantOnboardingAndAdminVerificationTest`, `TenantLocationSettingsTest`, `TenantOrderLifecycleAndStockTest`).
- **Keranjang, Checkout & Pre-Order** (`CartServiceTest`, `CartLivewireTest`, `CustomerSessionLoginTest`, `ResolveCustomerSessionTest`, `GuestCartCheckoutRestrictionTest`, `CheckoutServiceTest`, `PreOrderUseCaseTest`, `PlatformSettingsOrderIntegrationTest`).
- **Pembayaran QRIS, Webhook, Settlement & Withdrawal** (`FakeQrisGatewayTest`, `WebhookSignatureVerifierTest`, `QrisPaymentUseCaseTest`, `CheckoutPaymentFlowTest`, `PaymentVerificationUseCaseTest`, `WebhookSettlementTest`, `SettlePaymentTest`, `SplitPaymentUseCaseTest`, `AdminPaymentCrudTest`, `WithdrawalAndPayoutWebhookTest`).

#### 4.5.2 Pengujian Fungsional (*Black-Box* & Terintegrasi)

| ID TC | Modul / FR | Skenario Pengujian | Hasil Diharapkan | Hasil Aktual | Status |
| :--- | :--- | :--- | :--- | :--- | :---: |
| `TC-01` | Auth (`FR-AUTH-01/03`) | Registrasi akun baru dan login sesuai peran (`admin`, `tenant`, `customer`) | Password tersimpan ter-hash; redirect otomatis ke dashboard sesuai peran | Sesuai (`AuthenticationTest`, `RegistrationTest`) | **Lulus** |
| `TC-02` | Auth (`FR-AUTH-01`) | Pengguna anonim mencoba tambah keranjang toko atau membuka `/checkout` | Ditolak dan diarahkan ke `/login` dengan pesan notifikasi | Sesuai (`GuestCartCheckoutRestrictionTest`) | **Lulus** |
| `TC-03` | Onboarding (`FR-AUTH-02`) | Pengguna terverifikasi mendaftar toko di `/buka-toko` | Tenant tersimpan `pending`, saldo Rp0, `TenantRegisteredMail` terkirim, duplikasi ditolak | Sesuai (`TenantOnboardingAndAdminVerificationTest`) | **Lulus** |
| `TC-04` | Catalog (`FR-CUS-02`) | Pencarian nama/ras hewan serta filter tipe (`animal`/`good`), kategori, dan harga | Hanya produk tersedia milik tenant aktif yang cocok tampil di katalog | Sesuai (`PublicCatalogQuery`, `TenantProductTypeTest`) | **Lulus** |
| `TC-05` | Tenant (`FR-TEN-01`) | Tenant memperbarui `latitude`, `longitude`, dan radius (valid 1–100 km vs 0/150 km) | Data valid tersimpan; nilai di luar rentang ditolak validasi; lintas-tenant ditolak 403 | Sesuai (`TenantLocationSettingsTest`) | **Lulus** |
| `TC-06` | Tenant (`FR-TEN-02`) | Tenant menambah & mengubah produk bertipe `good` vs input salah `goods` | Tipe `good` tersimpan sesuai ENUM & tampil di tab Barang; tipe `goods` ditolak 422 | Sesuai (`TenantProductTypeTest`) | **Lulus** |
| `TC-07` | Ordering (`FR-CUS-03`) | Memasukkan produk dari 2 toko berbeda ke satu keranjang lalu *checkout* | Terbentuk 1 `Order` induk dan 2 `TenantOrder` terpisah dengan stok terkunci | Sesuai (`CheckoutServiceTest`, `SplitPaymentUseCaseTest`) | **Lulus** |
| `TC-08` | Pre-Order | Membuat pesanan *pre-order* terjadwal lalu menjalankan `ordering:release-scheduled` | Status awal `scheduled`, otomatis dirilis menjadi `new_order` saat jatuh tempo | Sesuai (`PreOrderUseCaseTest`) | **Lulus** |
| `TC-09` | Payments (`FR-PAY-01`) | Pembangkitan QRIS dinamis, kirim webhook HMAC valid vs signature salah vs *replay* | Signature salah ditolak 401; valid melunasi pesanan & *split settlement* selisih Rp0; *replay* tidak menggandakan saldo | Sesuai (`WebhookSettlementTest`, `SettlePaymentTest`, `QrisPaymentUseCaseTest`) | **Lulus** |
| `TC-10` | Orders (`FR-ORD-01`) | Tenant mengubah status `new_order` → `processing` → `in_transit` → `cancelled` | Stok terpotong sekali saat `processing` (idempoten) dan kembali penuh saat `cancelled` | Sesuai (`TenantOrderLifecycleAndStockTest`) | **Lulus** |
| `TC-11` | Withdrawal (`FR-ADM-01`) | Tenant tambah rekening & ajukan tarik dana Rp200.000 → Admin approve → Webhook payout `COMPLETED` | Saldo `available` pindah ke `held` + lock aktif; pasca-webhook status `paid`, `held` berkurang & tercatat di ledger | Sesuai (`WithdrawalAndPayoutWebhookTest`) | **Lulus** |
| `TC-12` | Withdrawal (`FR-ADM-01`) | Admin menolak pengajuan tarik dana (`reject`) | Status `rejected`, lock dilepas, `held_amount` kembali ke `available_amount` + ledger `release` | Sesuai (`WithdrawalAndPayoutWebhookTest`) | **Lulus** |
| `TC-13` | Security (`NFR-SEC-01`) | Operator Tenant A mencoba mengakses/mengubah produk, lokasi, atau pesanan Tenant B | Ditolak 403/404 oleh `SetTenantContext`, *global scope*, dan `scopeBindings` | Sesuai (`TenantIsolationTest`) | **Lulus** |
| `TC-14` | Admin (`FR-ADM-01`) | Admin menyetujui (`active`) dan menangguhkan (`suspended`) tenant | Status berubah + `TenantApprovedMail` / `TenantSuspendedMail` terkirim; non-admin ditolak 403 | Sesuai (`TenantOnboardingAndAdminVerificationTest`) | **Lulus** |

### 4.6 Kendala Pengembangan, Deployment, dan Solusinya

| No | Kendala yang Dihadapi | Penyebab Utama | Solusi yang Diterapkan |
| :-: | :--- | :--- | :--- |
| 1 | `ERROR 1698 (28000): Access denied for user 'root'@'localhost'` pada MariaDB saat provisioning di Altare.gg Sandbox | Lingkungan container/sandbox membatasi autentikasi plugin `unix_socket` untuk root MariaDB | Menambahkan mekanisme *fallback* `mariadbd --bootstrap --user=mysql` pada `deploy/setup-server.sh` dan mengarahkan aplikasi memakai user khusus `petmarket` melalui TCP `127.0.0.1:3306` |
| 2 | Perintah `php artisan optimize` gagal saat tahap *deployment* produksi | Terdapat duplikasi nama rute pada grup portal tenant serta direktori `views` pada modul Catalog belum terinisialisasi | Menyelesaikan konflik nama rute duplikat dan memastikan direktori view modul Catalog tersedia (commit `0432c75`, PR #48) |
| 3 | 18 pengujian Livewire dan `ModuleConventionTest` gagal saat dijalankan secara lokal | File cache rute lama (`bootstrap/cache/routes-v7.php`) sisa pengujian `optimize` menimpa registrasi rute dinamis fixture pengujian | Menjalankan `php artisan optimize:clear` sebelum *test suite*; seluruh pengujian langsung lulus 100% |
| 4 | Ketidakkonsistenan tipe produk `'goods'` vs `'good'` pada portal tenant dan seeder | Skema migrasi memakai `ENUM('animal', 'good')` dan katalog publik memfilter `'good'`, sedangkan `Tenant\ProductController` & view tenant memakai `'goods'`, serta `DemoShopSeeder` belum menetapkan kolom `type` eksplisit | Menyelaraskan seluruh validasi, filter, view Blade tenant, dan `DemoShopSeeder` menjadi `'good'` disertai pengujian `TenantProductTypeTest` (commit `096066e`) |
| 5 | Pelanggan anonim sempat dapat melompati login menuju proses *checkout* | Sesi keranjang tamu berbasis `customer_sessions` belum mengunci pintu masuk *checkout* sebelum autentikasi | Menambahkan middleware `auth` pada rute *checkout* dan pengalihan paksa pada komponen Livewire `checkout`/`menu-catalog` (PR #36) |
| 6 | Galat analisis statis PHPStan & pelanggaran format kode saat integrasi PR di CI | Perbedaan tipe generik PHPDoc pada relasi model dan gaya penulisan antar-anggota tim | Menyeragamkan format melalui `composer lint` (Laravel Pint) dan melengkapi anotasi tipe PHPStan hingga 0 error |

### 4.7 Rekap Kontribusi Tim

Berdasarkan riwayat repositori Git `fashihunnajib/petmarket` (per 14 Desember 2026, total **127 commit** dan **49 Pull Request tertutup/digabungkan hingga PR #49**):

| Anggota | NIM | Jumlah Commit | Fokus Kontribusi Terukur |
| :--- | :--- | :-: | :--- |
| Ahmad Fashihun Najib | 362558302002 | 54 | Arsitektur Modular, Migrasi/Seeder, Multi-Tenant Isolation, Modul Payments (QRIS/Webhook/Ledger/Outbox), Deployment Altare.gg + Cloudflare, Feature Tests |
| Faturrachman Wiguna | 362558302078 | 41 | Portal Admin, Portal Tenant (Dashboard, Produk, Lokasi, Pesanan, Saldo, Rekening, Withdrawal), Buka Toko Mandiri & Email, Payout Webhook, Pembaruan UI |
| Freza M. Akbar Azizi | 362558302076 | 18 | Modul Ordering (Keranjang Lintas-Tenant, Checkout, Alamat), UI Keranjang/Checkout, Perbaikan Lint & Test |
| Stephanus Kurnia Lesmana | 362558302075 | 12 | Modul Catalog Publik Multi-Tenant, Autentikasi Customer & Sesi Keranjang, Perbaikan CI & Foundation Test |
| *(Bot Otomatis)* `dependabot[bot]` | — | 2 | Pembaruan berkala versi GitHub Actions |

---

## BAB 5 PENUTUP

### 5.1 Kesimpulan

1. Aplikasi web **PetMarket** berhasil dirancang dan dibangun sebagai platform *marketplace multi-tenant* berbasis **Laravel 13**, **Livewire 4**, **MariaDB**, **Redis**, dan **Laravel Reverb** dengan pola **Modular Monolith** yang memisahkan tiga peran pengguna (Pelanggan, Operator Tenant, dan Super Admin) secara terisolasi.
2. Dari **12 kebutuhan fungsional (FR)** dan **4 kebutuhan non-fungsional (NFR)** pada dokumen SRS ISO/IEC/IEEE 29148:2018, sebanyak **5 FR dan 3 NFR terpenuhi penuh**, **5 FR dan 1 NFR terpenuhi sebagian**, serta **2 FR (`FR-CUS-01` dan `FR-LOG-01`) baru disiapkan pada level skema basis data dan model** (Tabel 4.2).
3. Kualitas kode dan logika inti telah diverifikasi melalui *quality gate* otomatis `composer test` dengan hasil **Laravel Pint lulus**, **PHPStan/Larastan 0 error**, dan **163/163 pengujian PHPUnit lulus (940 assertion)**.
4. Aplikasi berhasil di-deploy secara publik ke **Altare.gg Sandbox (Ubuntu 26.04 LTS)** dengan eksposur aman via **Cloudflare Tunnel** pada alamat **`https://petmarket.grapplecore.my.id`** lengkap dengan HTTPS, WebSocket real-time (`wss://`), Redis, dan pekerja latar belakang Supervisor.

### 5.2 Keterbatasan Sistem

1. **Payment Gateway & Payout Mode Sandbox**: Transaksi QRIS (`FakeQrisGateway`) dan pencairan dana (`PayoutGatewayService` driver `sandbox`) masih berjalan pada mode simulasi tanpa koneksi akun *merchant* produksi perbankan/Midtrans/Xendit.
2. **Validasi Jarak Geo-Fencing Sisi Pembeli (`FR-CUS-01`)**: Meskipun titik koordinat dan batas radius tenant sudah tersimpan, validasi jarak otomatis (*Haversine*) untuk menolak *checkout* hewan hidup di luar jangkauan belum aktif.
3. **Pemisahan Opsi Kurir Dinamis (`FR-LOG-01`)**: Model `order_deliveries` telah menyiapkan tipe `seller_courier_meetup` dan `regular_expedition`, tetapi alur *checkout* aktif belum membedakan otomatis opsi kurir hewan hidup vs ekspedisi reguler nasional.
4. **Input Atribut Barang & Pemicu Pencairan**: Form tambah/ubah produk di portal tenant belum menyimpan atribut khusus `product_goods` (berat gram, dimensi, tanggal kedaluwarsa). Selain itu, *split settlement* otomatis dilakukan saat QRIS terverifikasi lunas dan belum dilengkapi tombol konfirmasi penerimaan barang di halaman pelanggan.
5. **Email Produksi & Modul Kerangka**: Server produksi secara bawaan menggunakan `MAIL_MAILER=log` (hingga kredensial SMTP aktif dikonfigurasi), serta modul `Shipping` dan `Reporting` masih pada tahap kerangka (*scaffolding*).

### 5.3 Saran Pengembangan

1. **Integrasi Payment Gateway & Payout Produksi**: Menghubungkan antarmuka `PaymentGateway` dan `PayoutGatewayService` dengan API produksi Midtrans/Xendit beserta pengujian *webhook* pada lingkungan *staging* dan produksi.
2. **Aktivasi Geo-Fencing Haversine & Kurir Ganda**: Menambahkan input titik peta pada profil pelanggan, perhitungan jarak otomatis saat *checkout* hewan hidup, peringatan ketentuan pengiriman hewan pada katalog, serta integrasi API ongkos kirim ekspedisi reguler (misalnya RajaOngkir/Komerce) untuk produk barang.
3. **Mekanisme Escrow & Konfirmasi Penerimaan Pembeli**: Menyempurnakan alur `FR-ORD-01` dengan menahan dana di `held_amount` saat pembayaran lunas dan mencairkannya ke `available_amount` setelah pembeli menekan tombol konfirmasi terima (atau otomatis setelah batas waktu tertentu), disertai fitur ulasan dan rating produk.
4. **Penyempurnaan Form Barang, SMTP & Modul Reporting**: Melengkapi input `product_goods` pada portal tenant, mengaktifkan layanan SMTP/WhatsApp untuk notifikasi pesanan, serta mengembangkan modul `Reporting` dengan ekspor laporan keuangan PDF/Excel per periode.

---

## Daftar Pustaka

1. Laravel LLC. (2026). *Laravel 13.x Official Documentation*. Diakses pada 14 Desember 2026, dari <https://laravel.com/docs>.
2. Livewire. (2026). *Livewire 4 & Flux UI Documentation*. Diakses pada 14 Desember 2026, dari <https://livewire.laravel.com/docs>.
3. ISO/IEC/IEEE. (2018). *ISO/IEC/IEEE 29148:2018 Systems and software engineering — Life cycle processes — Requirements engineering*. Geneva: International Organization for Standardization.
4. MariaDB Foundation. (2026). *MariaDB Server Documentation*. Diakses pada 14 Desember 2026, dari <https://mariadb.com/kb/en/documentation/>.
5. Redis Ltd. (2026). *Redis Documentation*. Diakses pada 14 Desember 2026, dari <https://redis.io/docs/latest/>.
6. Cloudflare, Inc. (2026). *Cloudflare Zero Trust — Cloudflare Tunnel (`cloudflared`) Documentation*. Diakses pada 14 Desember 2026, dari <https://developers.cloudflare.com/cloudflare-one/connections/connect-networks/>.
7. Tailwind Labs. (2026). *Tailwind CSS v4 Documentation*. Diakses pada 14 Desember 2026, dari <https://tailwindcss.com/docs>.
8. PHPStan & Larastan Contributors. (2026). *Larastan — Static Analysis for Laravel*. Diakses pada 14 Desember 2026, dari <https://github.com/larastan/larastan>.

---

## Lampiran

### Lampiran A: Tautan Web Produksi dan Repositori GitHub

- **Aplikasi Web Produksi (Live)**: <https://petmarket.grapplecore.my.id>
- **Repositori GitHub**: <https://github.com/fashihunnajib/petmarket>
- **Dokumentasi Deployment Internal**: `docs/deployment-altare.md`

### Lampiran B: Panduan Instalasi Lokal dan Redeploy Produksi

**1. Instalasi Lingkungan Pengembangan Lokal:**
```bash
git clone https://github.com/fashihunnajib/petmarket.git
cd petmarket
composer setup
php artisan db:seed
php artisan storage:link
composer dev
```
*(Pastikan layanan MariaDB/MySQL dan Redis aktif serta kredensial `.env` telah disesuaikan.)*

**2. Pengujian Kualitas Lokal (`Quality Gate`):**
```bash
php artisan optimize:clear
composer test
```

**3. Redeploy Pembaruan ke Server Produksi (Altare.gg):**
```bash
# Dijalankan pada server produksi setelah perubahan digabungkan ke branch main
bash /var/www/petmarket/deploy/deploy.sh
```

### Lampiran C: Daftar Akun Demo dan Data Seeder

Data demo dibangkitkan secara idempoten melalui `DatabaseSeeder` dan `DemoShopSeeder` (3 toko demo: **PetMarket Demo Shop** `/toko/demo`, **Paw Care & Pets** `/toko/paw-care`, dan **Petonar Pet Shop** `/toko/petonar`).

| Peran | Email Akun Demo | Toko Tertaut | Kata Sandi Produksi |
| :--- | :--- | :--- | :--- |
| Super Admin | `admin@petmarket.test` | — (Panel `/admin/dashboard`) | *[Disertakan khusus pada dokumen laporan Word/DOCX untuk penguji]* |
| Operator Tenant | `tenant@petmarket.test` | PetMarket Demo Shop (`/tenant/demo/dashboard`) | *[Disertakan khusus pada dokumen laporan Word/DOCX untuk penguji]* |
| Operator Tenant | `petonar@petmarket.test` | Petonar Pet Shop (`/tenant/petonar/dashboard`) | *[Disertakan khusus pada dokumen laporan Word/DOCX untuk penguji]* |

> **Catatan Keamanan**: Kata sandi akun demo produksi sengaja tidak ditulis pada dokumen Markdown repositori publik. Pada lingkungan lokal (`php artisan db:seed`), kata sandi bawaan seeder adalah `password`.

### Lampiran D: Daftar Bukti Tangkapan Layar & Repositori

Daftar tangkapan layar yang dilampirkan pada dokumen cetak/Word:
1. Halaman Beranda & Katalog Publik PetMarket (`https://petmarket.grapplecore.my.id`) — Tampilan Desktop dan Mobile Responsif.
2. Halaman Login/Registrasi serta Pendaftaran Buka Toko Mandiri (`/login`, `/buka-toko`).
3. Halaman Keranjang Lintas-Tenant, Checkout, dan Layar Pembayaran QRIS Dinamis (`/toko/{shop}/checkout`, `/pesanan/{order}`).
4. Portal Operator Tenant: Dashboard KPI, Daftar/Form Produk, Pengaturan Lokasi & Radius, Pesanan, serta Saldo & Penarikan Dana (`/tenant/demo/*`).
5. Portal Super Admin: Dashboard, Manajemen/Verifikasi Tenant, Manajemen Pembayaran QRIS, dan Verifikasi Withdrawal (`/admin/*`).
6. Bukti Deployment Produksi (URL HTTPS aktif di browser, DevTools WS `101 Switching Protocols`, status `supervisorctl`) serta Bukti GitHub Pull Requests, CI Actions, dan Contributors.

### Lampiran E: Dokumen SRS dan ERD

- Dokumen spesifikasi kebutuhan lengkap mengacu pada berkas **`SRS_ Platform Multi-Tenant Jual Beli Hewan & Perlengkapan.docx`** (Standar ISO/IEC/IEEE 29148:2018).
- Diagram relasi entitas awal mengacu pada berkas **`petmarket_ERD.pdf`** (Halaman 1).
