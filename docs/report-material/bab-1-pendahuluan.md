# Materi BAB I — Pendahuluan (Draft Akademik)

> **Catatan Audit:** Seluruh poin teknis di bawah ini bersumber dari hasil penelusuran source code `PT-Arsikon`. Poin non-kode (profil perusahaan, struktur organisasi lapangan, wawancara stakeholder) ditandai **[PERLU KONFIRMASI]** untuk dilengkapi oleh penulis laporan.

---

## 1.1 Latar Belakang

Berdasarkan dokumen sistem (`README.md`) dan struktur implementasi aplikasi, **PT Arsikon Cipta Karya** merupakan perusahaan yang bergerak di bidang konstruksi dan membutuhkan pengelolaan operasional proyek secara terintegrasi. Dalam operasional proyek konstruksi, terdapat tantangan kompleks meliputi:
1. Pemisahan dan koordinasi stok antara **Gudang Pusat (Central)** dan **Gudang Proyek (Site/Field)**.
2. Pengendalian alur pengadaan material mulai dari permintaan lapangan (*Material Request*), pengajuan pembelian (*Procurement Request*), penerbitan *Purchase Order* (PO) resmi, hingga penerimaan barang (*Goods Receipt*) dan pencatatan selisih/kerugian pengiriman (*Transit Loss*).
3. Pengelolaan siklus hidup alat kerja (*Tool Assignments*, *Inspections*, *Maintenances*).
4. Pencatatan belanja harian mendesak di lapangan (*Purchase Receipts*), buku catatan material cor/sewa alat/mobilisasi/material curah (*Project Material Notes*), serta pengendalian kas operasional proyek (*Project Balance Requests* & *Payments*).

* **[PERLU KONFIRMASI]:** Data historis perusahaan (tahun berdiri, visi/misi, alamat kantor, jumlah proyek aktif, dan studi kasus kendala pencatatan manual sebelum sistem dibangun).

---

## 1.2 Rumusan Masalah (Berbasis Cakupan Sistem Aktual)

1. Bagaimana merancang dan mengimplementasikan sistem informasi manajemen operasional konstruksi berbasis web yang mengintegrasikan pengelolaan multi-gudang, pengadaan, distribusi logistik, peralatan, dan kas operasional proyek pada PT Arsikon Cipta Karya?
2. Bagaimana menerapkan pemisahan wewenang (*Separation of Duties*) dan kendali akses berbasis peran (*Role-Based Access Control*) untuk 9 peran operasional (mulai dari *Owner* yang bersifat *read-only*, *Admin Pusat*, *Logistik*, *Teknis*, hingga *Pengadaan*)?
3. Bagaimana menjaga integritas data stok, pelacakan mutasi barang, serta transparansi pelaporan keuangan dan log harian proyek secara akuntabel?

---

## 1.3 Tujuan & Manfaat Penelitian / Kerja Praktik

### Tujuan
- Menghasilkan dokumentasi dan analisis sistem terintegrasi berbasis **Laravel 12 + MySQL + Tailwind CSS + Alpine.js** untuk mendukung operasional PT Arsikon Cipta Karya.
- Memverifikasi alur bisnis, skema basis data (53 tabel dalam 7 kelompok migrasi), serta mekanisme keamanan dan otorisasi antar-gudang.

### Manfaat
- **Bagi Perusahaan:** Meminimalisir risiko selisih stok, kebocoran informasi komersial (melalui mekanisme *Blind PO*), dan keterlambatan pelaporan nota/kas lapangan.
- **Bagi Akademik:** Menjadi referensi implementasi arsitektur *Monolithic Modular MVC + Service Layer* dan RBAC pada domain manajemen konstruksi.

---

## 1.4 Batasan Masalah

Berdasarkan implementasi aktual pada repositori:
1. Sistem berfokus pada aplikasi web internal (`routes/web.php`) dengan 1 endpoint API autentikasi (`/api/user`) dan kanal WebSocket privat (`routes/channels.php`).
2. Pengelolaan mencakup 14 modul fungsional utama (Master Data, Inventori, MR, PR, PO, Distribusi, Goods Receipt, Transit Loss, Pemakaian Material, Log Harian, Peminjaman Alat, Nota Harian, Buku Catatan Proyek, dan Keuangan/Kas Proyek).
3. **[PERLU KONFIRMASI]:** Periode waktu pelaksanaan magang/proyek dan cakupan proyek konstruksi yang dijadikan objek uji coba lapangan.
