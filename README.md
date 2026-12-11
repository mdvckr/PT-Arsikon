# PT Arsikon Cipta Karya — Enterprise Warehouse & Construction Logistics Management System

<p align="center">
  <img src="public/assets/Logo-Dashboard.png" alt="PT Arsikon Cipta Karya Logo" width="120" style="border-radius: 12px; margin-bottom: 12px;">
</p>

<p align="center">
  <strong>Sistem Informasi Manajemen Gudang, Pengadaan, Distribusi Logistik, Alat Kerja, Nota Harian & Kas Proyek Konstruksi Terintegrasi</strong>
</p>

<p align="center">
  <img src="https://img.shields.io/badge/Laravel-12.x-FF2D20?style=for-the-badge&logo=laravel&logoColor=white" alt="Laravel 12">
  <img src="https://img.shields.io/badge/PHP-8.2+-777BB4?style=for-the-badge&logo=php&logoColor=white" alt="PHP 8.2+">
  <img src="https://img.shields.io/badge/MySQL-8.0+-4479A1?style=for-the-badge&logo=mysql&logoColor=white" alt="MySQL 8.0+">
  <img src="https://img.shields.io/badge/TailwindCSS-3.x-38B2AC?style=for-the-badge&logo=tailwind-css&logoColor=white" alt="Tailwind CSS">
  <img src="https://img.shields.io/badge/Alpine.js-3.x-8BC0D0?style=for-the-badge&logo=alpine.js&logoColor=white" alt="Alpine.js">
  <img src="https://img.shields.io/badge/Security-OWASP%20Hardened-0A5C36?style=for-the-badge&logo=shield&logoColor=white" alt="Security Hardened">
  <img src="https://img.shields.io/badge/Architecture-Multi--Warehouse-EA580C?style=for-the-badge" alt="Multi-Warehouse">
</p>

---

## 📑 Daftar Isi

- [Tentang Sistem](#-tentang-sistem)
- [Arsitektur & Fitur Utama](#-arsitektur--fitur-utama)
- [Tech Stack](#-tech-stack)
- [Panduan Setup Lokal (Lengkap)](#-panduan-setup-lokal-lengkap)
- [Daftar Akun Bawaan (9 Role Kanonikal)](#-daftar-akun-bawaan-9-role-kanonikal)
- [Pengujian Otomatis (Testing)](#-pengujian-otomatis-testing)
- [Panduan Deployment Produksi](#-panduan-deployment-produksi)
- [Dokumentasi Proyek & Audit](#-dokumentasi-proyek--audit)
- [Lisensi](#-lisensi)

---

## 🏢 Tentang Sistem

**PT Arsikon Cipta Karya WMS** adalah aplikasi web internal untuk mengelola rantai pasok (*supply chain*), pengadaan material (*procurement*), distribusi logistik antar-gudang, siklus hidup alat kerja (*tool lifecycle*), pencatatan nota pembelian harian, buku catatan proyek, serta kas operasional proyek konstruksi.

Sistem ini menerapkan isolasi multi-gudang (**Gudang Pusat** vs **Gudang Proyek**), pemisahan tugas (*Separation of Duties*), penguncian mode *read-only* untuk akun **Owner**, reservasi stok *in-transit*, mitigasi kerugian transit (*transit loss claim*), serta notifikasi *real-time*.

---

## ⚡ Arsitektur & Fitur Utama

```
                     ┌─────────────────────────────────────────────────────────┐
                     │          KANTOR PUSAT / ADMIN PUSAT / OWNER             │
                     │  - Manajemen Master Data (Material, Alat, Supplier)     │
                     │  - Persetujuan PO Resmi & Verifikasi Pembayaran Vendor  │
                     │  - Monitoring Eksekutif & Audit Keamanan                │
                     └────────────────────────────┬────────────────────────────┘
                                                  │
                      ┌───────────────────────────┴───────────────────────────┐
                      ▼                                                       ▼
  ┌───────────────────────────────────────┐               ┌───────────────────────────────────────┐
  │         GUDANG PUSAT (CENTRAL)        │               │      GUDANG PROYEK (SITE / FIELD)     │
  │  - Penerimaan PO Supplier (GR)        │               │  - Permintaan Material (PO Lapangan)  │
  │  - Surat Jalan & Distribusi Out       │◄─[Surat Jalan]┤  - Penerimaan Distribusi In           │
  │  - Penanganan Klaim Kerugian Transit  │ (In-Transit)  │  - Nota Harian & Pengajuan Kas Proyek │
  │  - Inventori & Penyesuaian Stok       │               │  - Pemakaian Material & Pinjam Alat   │
  └───────────────────────────────────────┘               └───────────────────────────────────────┘
```

1. **Multi-Gudang & Workspace Switcher:** Perpindahan konteks gudang aktif berbasis sesi (`POST /workspace/switch`) tanpa perlu login ulang.
2. **Pengadaan & Purchase Order (PO):** Alur *Material Request* (PO Lapangan) → *Procurement Request* → *Purchase Order* (dukungan multi-PO, import item Excel, jadwal pengiriman bertahap, anti self-approval, serta cetak **PO Resmi** & **PO Lapangan/Blind PO**).
3. **Distribusi, Penerimaan Barang & Kerugian Transit:** Surat Jalan antar-gudang (`qty_in_transit`), konfirmasi *Goods Receipt*, dan klaim selisih/kerusakan (`transit_losses`).
4. **Manajemen Alat & Log Harian:** Peminjaman alat, inspeksi pengembalian (*good/damaged/lost*), pemeliharaan (*maintenance*), serta agregasi Log Harian Proyek per gudang dan tanggal.
5. **Nota Harian, Buku Catatan Proyek & Kas Operasional:** Pencatatan nota belanja harian lapangan, 4 sub-buku catatan proyek (Material/Cor, Sewa Alat, Mobilisasi Antar-Proyek, Material Curah), pengajuan kas lapangan (*Project Balance Requests*), serta verifikasi pembayaran (*Payments*).
6. **Keamanan & Realtime:** Global middleware `SecurityHeaders`, `DdosProtection`, `EnsureNotReadOnlyOwner`, `auth.session`, akses berkas privat via `/secure-attachments/{path}`, notifikasi WebSocket (**Laravel Reverb**), WebPush (VAPID), dan **PWA**.

---

## 🛠 Tech Stack

| Komponen | Teknologi |
| :--- | :--- |
| **Backend** | PHP `^8.2`, Laravel `^12.0` |
| **Database** | MySQL 8.0+ / MariaDB 10.6+ |
| **Autentikasi & RBAC** | Laravel Breeze `^2.3`, Laravel Sanctum `^4.0`, Spatie Laravel Permission `^6.25` |
| **Realtime & Push** | Laravel Reverb `^1.12`, Laravel Echo `^2.6.1`, Pusher JS `^8.6.0`, WebPush `13.0` |
| **Frontend** | Tailwind CSS `^3.1.0`, Alpine.js `^3.4.2`, Vite `^5.0.0`, GSAP `^3.15.1`, Lenis `^1.3.27` |
| **Dokumen & Export** | Barryvdh DomPDF `^3.1`, Maatwebsite Excel `^3.1` |
| **Testing** | PHPUnit `^11.0`, Playwright Test `^1.64.0` |

---

## 🚀 Panduan Setup Lokal (Lengkap)

### 1. Prasyarat Sistem
Pastikan perangkat sudah terpasang:
- **PHP >= 8.2** dengan ekstensi: `pdo_mysql`, `mbstring`, `fileinfo`, `gd`, `xml`, `bcmath`, `curl`, `openssl`, `zip`
- **Composer >= 2.x**
- **Node.js >= 18.x** & **npm**
- **MySQL >= 8.0** atau **MariaDB >= 10.6**
- **Git**

### 2. Kloning & Instalasi Dependensi
```bash
git clone https://github.com/mdvckr/PT-Arsikon.git
cd PT-Arsikon

composer install
npm install
```

### 3. Buat Database MySQL
Buat database kosong untuk aplikasi (dan opsional untuk testing):
```sql
CREATE DATABASE pt_arsikon CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE pt_arsikon_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

### 4. Konfigurasi File `.env`
Salin template konfigurasi:
```bash
# Linux / macOS / Git Bash
cp .env.example .env

# Windows PowerShell
Copy-Item .env.example .env
```

Sesuaikan bagian penting di `.env` untuk lingkungan lokal (`http://127.0.0.1:8000`):
```env
APP_NAME="PT Arsikon"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=pt_arsikon
DB_USERNAME=root
DB_PASSWORD=

# Penting untuk akses lokal via HTTP (non-HTTPS) agar tidak terkena error 419 CSRF:
SESSION_DRIVER=file
SESSION_SECURE_COOKIE=false
SESSION_SAME_SITE=lax
```

Kemudian buat *application key* dan tautan storage:
```bash
php artisan key:generate
php artisan storage:link
```

### 5. Migrasi & Seeding Data Awal
```bash
php artisan migrate:fresh --seed
```
Perintah ini akan membuat **53 tabel** beserta 9 role kanonikal, permission, gudang pusat/proyek, master data awal, dan 9 akun uji.

### 6. Build Frontend & Jalankan Aplikasi
Buka **2 terminal** (atau 3 terminal jika mengaktifkan notifikasi realtime Reverb):

- **Terminal 1 — Server Laravel:**
  ```bash
  php artisan serve
  ```
- **Terminal 2 — Asset Bundler (Mode Development):**
  ```bash
  npm run dev
  ```
  *(Atau jalankan `npm run build` satu kali jika tidak ingin menjalankan dev server Vite).*
- **Terminal 3 — WebSocket Realtime (Opsional, untuk notifikasi live):**
  ```bash
  php artisan reverb:start
  ```

Akses aplikasi di browser: **`http://127.0.0.1:8000`**

> [!TIP]
> **Troubleshooting Umum Setup Lokal:**
> - **Error `419 Page Expired` saat login lokal:** Pastikan `SESSION_SECURE_COOKIE=false` di `.env` jika mengakses lewat `http://` (bukan `https://`), lalu jalankan `php artisan config:clear`.
> - **Error gambar/lampiran tidak muncul:** Pastikan `php artisan storage:link` sudah dijalankan dan folder `storage/` memiliki izin tulis.
> - **Scheduler otomatis (opsional):** Jalankan `php artisan schedule:work` untuk mengaktifkan pengecekan harian keterlambatan PO & peminjaman alat *overdue*.

---

## 👥 Daftar Akun Bawaan (9 Role Kanonikal)

Berdasarkan `database/seeders/RoleAndPermissionSeeder.php`, kata sandi bawaan seluruh akun uji adalah **`password123`** (dapat diubah melalui `SEED_DEFAULT_PASSWORD` di `.env`):

| No | Email | Role Kanonikal | Cakupan Akses Utama |
| :--- | :--- | :--- | :--- |
| 1 | `owner@arsikon.co.id` | `Owner` | **Monitoring Eksekutif (Read-Only):** Akses baca seluruh gudang & laporan; mutasi data diblokir. |
| 2 | `admin.pusat@arsikon.co.id` | `Admin Pusat` | **Full Access:** Mengelola user, role, gudang, proyek, master data, pengadaan, dan seluruh modul. |
| 3 | `logistik.pusat@arsikon.co.id` | `Admin Logistik Pusat` | **Logistik Pusat:** Stok gudang pusat, GR supplier, Surat Jalan keluar, pemakaian, alat, transit loss. |
| 4 | `logistik.proyek@arsikon.co.id` | `Admin Logistik Proyek` | **Logistik Lapangan:** Stok gudang proyek, penerimaan distribusi, pemakaian material, peminjaman alat. |
| 5 | `admin.pengadaan@arsikon.co.id` | `Admin Pengadaan` | **Pengadaan Pusat:** PR, PO Resmi, approval MR, Nota Harian, Keuangan/Pembayaran, approval Kas Proyek. |
| 6 | `po.proyek@arsikon.co.id` | `Admin Pengadaan Proyek` | **Pengadaan Lapangan:** Pencatatan Nota Pembelian Harian, Buku Catatan Proyek, dan Pengajuan Kas Proyek. |
| 7 | `engineer.prj1@arsikon.co.id` | `Site Engineer` | **Teknis Lapangan:** Pengajuan PO Lapangan (MR), Log Harian Proyek, melihat stok inventori. |
| 8 | `manager.prj1@arsikon.co.id` | `Site Manager` | **Manajemen Lapangan:** Approval MR, pencatatan Goods Receipt proyek, Log Harian Proyek. |
| 9 | `pm.prj1@arsikon.co.id` | `Project Manager` | **Pimpinan Proyek:** Approval MR, pengawasan penerimaan barang & aktivitas proyek. |

---

## 🧪 Pengujian Otomatis (Testing)

Konfigurasi `phpunit.xml` menggunakan database terpisah **`pt_arsikon_test`** agar tidak mengganggu database pengembangan utama. Pastikan database `pt_arsikon_test` sudah dibuat di MySQL, lalu jalankan:

```bash
# Menjalankan seluruh rangkaian test
php artisan test

# Menjalankan file test spesifik
php artisan test tests/Feature/SidebarNavigationTest.php
php artisan test tests/Feature/SecurityHardeningPhaseTest.php
php artisan test tests/Feature/SeparationOfDutiesTest.php
```

---

## 🚢 Panduan Deployment Produksi

1. Set `APP_ENV=production`, `APP_DEBUG=false`, dan `SESSION_SECURE_COOKIE=true` (wajib HTTPS).
2. Jalankan kompilasi aset dan optimasi cache Laravel:
   ```bash
   composer install --no-dev --optimize-autoloader
   npm ci && npm run build
   php artisan migrate --force
   php artisan optimize
   ```
3. Jalankan *background worker* dan *cron scheduler*:
   ```bash
   * * * * * cd /var/www/PT-Arsikon && php artisan schedule:run >> /dev/null 2>&1
   ```
   *(Gunakan Supervisor untuk menjaga proses `php artisan queue:work` dan `php artisan reverb:start` tetap aktif).*

---

## 📚 Dokumentasi Proyek & Audit

- **Master Audit Sistem:** [docs/PROJECT_AUDIT_MASTER.md](docs/PROJECT_AUDIT_MASTER.md)
- **Audit Teknis Detail (01–12):** [docs/audit/](docs/audit/)
- **Materi Laporan Akademik (BAB I–V):** [docs/report-material/](docs/report-material/)
- **Catatan Perubahan & Task:** [docs/PERUBAHAN.md](docs/PERUBAHAN.md)

---

## 📄 Lisensi

Hak Cipta © 2026 **PT Arsikon Cipta Karya**. Seluruh hak cipta dilindungi undang-undang.  
Perangkat lunak *proprietary* internal PT Arsikon Cipta Karya.
