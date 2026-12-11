# Materi BAB II — Tinjauan Pustaka (Kerangka Konsep Terverifikasi)

> **Catatan Akademik:** Dokumen ini menyusun daftar konsep dan teknologi yang **terbukti digunakan di dalam source code**. Referensi/sitasi buku atau jurnal ilmiah harus ditambahkan oleh penulis sesuai pedoman kampus (**BELUM DITEMUKAN / PERLU KONFIRMASI**).

---

## 2.1 Konsep Sistem Informasi Manajemen Konstruksi & WMS
- **Enterprise Warehouse Management System (WMS) Multi-Gudang:** Pengelolaan stok terpisah per lokasi (`warehouses` bertipe `central` dan `project`) dengan pencatatan mutasi historis (`stock_mutations`) dan stok dalam perjalanan (`qty_in_transit`).
- **Procurement & Supply Chain Control:** Penerapan *Separation of Duties* (pemisahan pembuat dokumen dan pemberi persetujuan) serta *Blind Purchase Order* untuk menyembunyikan harga komersial di dokumen lapangan.

## 2.2 Framework & Teknologi yang Digunakan (Dari `composer.json` & `package.json`)
1. **PHP `^8.2` & Laravel `^12.0`:** Framework backend dengan pola MVC (*Model-View-Controller*), Eloquent ORM, Form Request Validation, Policies, dan Service Layer.
2. **MySQL (Database Relasional):** Penyimpanan data terstruktur dengan *foreign key constraints*, *composite indexes*, dan mekanisme *row-level locking* (`lockForUpdate()`).
3. **Spatie Laravel Permission (`^6.25`):** Implementasi *Role-Based Access Control* (RBAC) dengan 9 role kanonikal dan 60+ permission granular.
4. **Laravel Breeze (`^2.3`) & Sanctum (`^4.0`):** Autentikasi berbasis sesi + proteksi CSRF dan token API.
5. **Laravel Reverb (`^1.12`), Laravel Echo (`^2.6.1`), Pusher JS (`^8.6.0`) & WebPush (`13.0`):** Komunikasi real-time WebSocket pada private channels dan notifikasi push PWA.
6. **Tailwind CSS (`^3.1.0`), Alpine.js (`^3.4.2`), GSAP (`^3.15.1`), Lenis (`^1.3.27`), Blade Lucide Icons (`^2.0`):** Pembangunan antarmuka responsif dan interaktif.
7. **Barryvdh DomPDF (`^3.1`) & Maatwebsite Excel (`^3.1`):** Generasi laporan PDF (PO, Surat Jalan, Nota, Log Harian, Kas) dan import/export spreadsheet Excel.
8. **PHPUnit (`^11.0`) & Playwright (`^1.64.0`):** Pengujian otomatis (*Unit Test* & *Feature Test*).

## 2.3 Metodologi Pengembangan Perangkat Lunak (Scrum)
- **Klaim dalam Dokumentasi (`README.md`):** Proyek mengadopsi kerangka kerja **Agile Scrum** dengan catatan perubahan di `docs/PERUBAHAN.md`.
- **Status Bukti:** Perlu dilengkapi sitasi teori Scrum (mis. Schwaber & Sutherland) serta konfirmasi pelaksanaan ritual Scrum aktual oleh tim pengembang.
