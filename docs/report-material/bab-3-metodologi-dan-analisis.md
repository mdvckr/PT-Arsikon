# Materi BAB III — Metodologi & Analisis Sistem

> **Sumber Teknis Terverifikasi:** `README.md`, `docs/PERUBAHAN.md`, `docs/audit/02` s.d. `07`.

---

## 3.1 Verifikasi Metodologi Pengembangan (Scrum)

- Dokumentasi proyek (`README.md` baris 411–422) menyatakan penggunaan kerangka kerja **Agile Scrum**, dan `docs/PERUBAHAN.md` mencatat riwayat task pengerjaan (`T1`–`T6`, `T18`, dll.) lengkap dengan *baseline*, daftar berkas terdampak, dan hasil verifikasi tes.
- **Temuan Audit:** Artefak Scrum formal (Product Backlog prioritas, Sprint Planning, Sprint Backlog, Burndown Chart, Daily Scrum notes, Sprint Review & Retrospective) **BELUM DITEMUKAN / PERLU KONFIRMASI** di repositori. Penulis laporan perlu mengonfirmasi apakah artefak tersebut disimpan di alat manajemen proyek eksternal (seperti Jira/Trello/Notion).

---

## 3.2 Analisis Aktor & Hak Akses (9 Role Kanonikal)

Berdasarkan `app/Support/RolePermissionDefinitions.php`:
1. **`Owner`:** Monitoring eksekutif lintas gudang, murni *read-only* (dijaga `EnsureNotReadOnlyOwner`).
2. **`Admin Pusat`:** Pengelola penuh seluruh modul, pengguna, role, gudang, dan proyek.
3. **`Admin Logistik Pusat`:** Pengelola master data, pengiriman Surat Jalan dari pusat, penerimaan barang pusat, pemakaian material, peminjaman alat, dan klaim transit loss.
4. **`Admin Logistik Proyek`:** Pengelola stok gudang proyek, penerimaan distribusi, pemakaian material proyek (*bypass approval* pada gudang proyek sendiri via `MaterialUsagePolicy`), dan peminjaman alat.
5. **`Site Engineer`:** Pengajuan PO Lapangan (*Material Request*), pemantauan Log Harian Proyek dan inventori.
6. **`Site Manager` & `Project Manager`:** Sama seperti *Site Engineer* ditambah wewenang persetujuan *Material Request* dan pencatatan *Goods Receipt*.
7. **`Admin Pengadaan`:** Pengelolaan PR, PO Resmi, persetujuan MR, Nota Harian, verifikasi/pembayaran keuangan, dan persetujuan pengajuan kas proyek.
8. **`Admin Pengadaan Proyek`:** Pencatatan Nota Pembelian Harian, Buku Catatan Proyek, dan Pengajuan Kas Lapangan (diblokir dari modul PO Resmi).

---

## 3.3 Analisis Kebutuhan Fungsional & Non-Fungsional

### Kebutuhan Fungsional (Terverifikasi dari 14 Modul)
- Manajemen Multi-Gudang & *Workspace Switcher*.
- Manajemen Master Data (Material, Alat, Kategori, Satuan, Supplier).
- Pengelolaan Inventori, *Stock Adjustment*, dan *Stock Mutation Ledger*.
- Alur Permintaan Material (MR), Pengadaan (PR), Purchase Order (PO Resmi & Blind PO), serta Jadwal Pengiriman Bertahap.
- Alur Distribusi/Surat Jalan, Penerimaan Barang (GR), dan Klaim Kerugian Transit.
- Alur Pemakaian Material, Siklus Peminjaman & Maintenance Alat, serta Log Harian Proyek.
- Alur Nota Pembelian Harian, Buku Catatan Proyek (4 sub-modul), Keuangan & Pengajuan Kas Proyek.
- Notifikasi Real-time (Reverb WebSocket + WebPush PWA).

### Kebutuhan Non-Fungsional (Terverifikasi dari Implementasi Keamanan)
- **Keamanan:** Middleware `SecurityHeaders`, `DdosProtection`, rate limiting login/reset password, validasi unggah file (`SecureUploadService`), dan penyimpanan berkas privat (`SecureAttachmentController`).
- **Integritas Data:** Transaksi atomik `DB::transaction()` dan *pessimistic locking* `lockForUpdate()` pada mutasi stok.
- **Usabilitas:** Sidebar dinamis berbasis peran (`layouts/app.blade.php`), cetak PDF & export Excel siap pakai.

*(Rujukan diagram ERD dan 11 Flowchart BPMN/Activity tersedia pada `docs/audit/04-database-analysis.md` dan `docs/audit/07-business-workflow.md`.)*
