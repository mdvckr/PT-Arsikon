# 01 — Project Overview: PT Arsikon Cipta Karya Operational Management System

> **Status Audit:** Read-Only Source Code Investigation  
> **Lokasi Repositori:** `d:\PROJECET\PT-Arsikon`  
> **Tanggal Audit:** 2026-12-02  

---

## 1. Identitas & Tujuan Sistem

Berdasarkan `README.md` dan struktur aplikasi, sistem ini adalah **PT Arsikon Cipta Karya WMS (Enterprise Warehouse & Construction Logistics Management System)** — sebuah sistem informasi manajemen operasional berbasis web untuk perusahaan kontraktor konstruksi.

Tujuan fungsional utama yang teridentifikasi di dalam kode sumber meliputi:
1. **Manajemen Multi-Gudang & Proyek:** Pemisahan peran antara Gudang Pusat (Sentral) dan Gudang Proyek (Site/Lapangan) dengan fitur pergantian konteks gudang aktif (*workspace switcher*) berbasis sesi.
2. **Pengadaan & Pembelian (Procurement & Purchasing):** Alur permintaan pengadaan (*Procurement Request*), penerbitan *Purchase Order* (PO) resmi dan PO lapangan (*blind PO*), serta penjadwalan pengiriman vendor.
3. **Logistik, Distribusi & Inventaris:** Permintaan material proyek (*Material Request / PO Lapangan*), pengiriman antar-gudang (*Distributions / Surat Jalan*), penerimaan barang (*Goods Receipts*), pelacakan selisih/kerugian transit (*Transit Losses*), pemakaian material (*Material Usages*), serta *stock opname*.
4. **Manajemen Siklus Hidup Alat Kerja (Tools Management):** Inventarisasi alat, peminjaman alat (*Tool Assignments*), inspeksi pengembalian, dan riwayat pemeliharaan.
5. **Pencatatan Nota Harian & Kas Operasional Proyek:** Pencatatan nota pembelian harian lapangan (*Purchase Receipts*), buku catatan proyek (*Project Material Notes*: buku kas/material, sewa alat, transfer, material curah), pengajuan kas lapangan (*Project Balance Requests*), serta verifikasi pembayaran (*Payments*).
6. **Pelaporan Harian & Real-Time Notification:** Log harian proyek (*Daily Log*), notifikasi *real-time* via Laravel Reverb (WebSocket) dan WebPush PWA.

---

## 2. Technology Stack (Terverifikasi dari `composer.json` & `package.json`)

### A. Backend
| Komponen | Paket / Versi | Keterangan |
|---|---|---|
| Bahasa Pemrograman | PHP `^8.2` | Didefinisikan di `composer.json` |
| Framework Utama | `laravel/framework` `^12.0` | Menggunakan struktur `app/Http/Kernel.php` |
| Autentikasi Web | `laravel/breeze` `^2.3` | Login, register, reset password, verifikasi email |
| API Token | `laravel/sanctum` `^4.0` | Digunakan pada endpoint `/api/user` |
| RBAC (Role & Permission) | `spatie/laravel-permission` `^6.25` | Manajemen 9 role dan permission granular |
| WebSocket / Realtime | `laravel/reverb` `^1.12` | Private channels (`user.{id}`, `admin-pusat`, `owner-monitoring`, `warehouse.{warehouseId}`) |
| Web Push Notification | `laravel-notification-channels/webpush` `13.0` | Integrasi Service Worker (`/sw.js`) & VAPID |
| Export PDF | `barryvdh/laravel-dompdf` `^3.1` | Cetak PO, Surat Jalan, Penerimaan, Nota, Pengajuan Kas, Laporan |
| Export / Import Excel | `maatwebsite/excel` `^3.1` | Import/Export PO, Laporan Mingguan Nota, Buku Catatan Proyek |
| Icon Library (Blade) | `mallardduck/blade-lucide-icons` `^2.0` | Komponen `<x-lucide-*>` |
| HTTP Client | `guzzlehttp/guzzle` `^7.2` | — |

### B. Frontend & Asset Bundling
| Komponen | Paket / Versi | Keterangan |
|---|---|---|
| Build Tool | `vite` `^5.0.0` + `laravel-vite-plugin` `^1.0.0` | Entry points: `resources/css/app.css`, `resources/js/app.js` |
| CSS Framework | `tailwindcss` `^3.1.0` + `@tailwindcss/forms` `^0.5.2` | Dipadukan dengan custom enterprise CSS di `layouts/app.blade.php` |
| JS Reactivity | `alpinejs` `^3.4.2` | Dropdown sidebar, modal, interaktivitas UI |
| Animasi & Smooth Scroll | `gsap` `^3.15.1` (`ScrollTrigger`, `Flip`), `lenis` `^1.3.27` | Diimpor di `resources/js/app.js` |
| Realtime Client | `laravel-echo` `^2.6.1`, `pusher-js` `^8.6.0` | Koneksi ke Laravel Reverb |
| HTTP Client JS | `axios` `^1.6.4` | — |
| UI Alert & Icon CDN | SweetAlert2, FontAwesome 6.5.1, Google Fonts (Inter) | Dimuat di `resources/views/layouts/app.blade.php` |

### C. Testing & Developer Tooling (`require-dev` & `devDependencies`)
- **PHPUnit** `^11.0`, **Mockery** `^1.6`, **Faker** `^1.23`, **Laravel Pint** `^1.13`, **Spatie Ignition** `^2.4`, **Playwright Test** `^1.64.0`.

---

## 3. Verifikasi Metodologi Pengembangan (Scrum)

- `README.md` (baris 411–422) menyebutkan bahwa proyek mengadopsi kerangka kerja **Agile Scrum** dengan catatan riwayat perubahan di `docs/PERUBAHAN.md`.
- Pemeriksaan aktual terhadap `docs/PERUBAHAN.md` menunjukkan format catatan **engineering task log** bernomor (`T1`–`T6`, `T18`, dll.) yang berisi baseline bug, daftar perubahan berkas, dan hasil verifikasi tes PHPUnit/browser.
- **Status Akademik:**
  - Bukti implementasi iteratif & dokumentasi perubahan (`docs/PERUBAHAN.md`): **DITEMUKAN**.
  - Artefak Scrum formal (Product Backlog bernilai bisnis, Sprint Planning, Sprint Backlog, Burndown Chart, Daily Scrum log, Sprint Review, Sprint Retrospective): **BELUM DITEMUKAN / PERLU KONFIRMASI**.

---

## 4. Struktur Direktori Utama

- `app/Http/Controllers/` — 29 file controller (termasuk `Auth/*` dan `Controller.php`).
- `app/Services/` — Layanan bisnis terpisah (`DashboardMetricService`, `StockService`, `DistributionService`, `GoodsReceiptService`, `MaterialRequestService`, `MaterialUsageService`, `MaterialLedgerService`, `ToolManagementService`, `TransitLossService`, `DailyLogService`, `SecureUploadService`, `SecurityLogger`, dll.).
- `app/Support/` — Helper/definisi kanonik seperti `RolePermissionDefinitions.php` dan `NotificationHelper.php`.
- `app/Models/`, `app/Policies/`, `app/Exports/`, `app/Events/`, `app/Listeners/`, `app/Http/Requests/`, `app/Http/Middleware/`.
- `database/migrations/` — 7 file migrasi konsolidasi (`2026_01_01_000001` s.d. `000007`).
- `routes/` — `web.php`, `auth.php`, `api.php`, `channels.php`, `console.php`.
- `resources/views/` — Layout utama `layouts/app.blade.php`, komponen Blade, dan view per modul.
- `tests/` — `Feature/` dan `Unit/`.
