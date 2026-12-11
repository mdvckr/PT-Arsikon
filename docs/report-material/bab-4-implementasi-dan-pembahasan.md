# Materi BAB IV — Implementasi & Pembahasan

> **Sumber Teknis Terverifikasi:** `docs/audit/02` s.d. `12`.

---

## 4.1 Implementasi Arsitektur & Basis Data
- Aplikasi diimplementasikan dengan pola **Laravel 12 Monolithic Modular MVC + Service Layer**. Logika transaksi kritis (seperti mutasi stok, distribusi antar-gudang, penerimaan barang, pemakaian material, peminjaman alat, dan perhitungan buku catatan material) dipisahkan ke dalam 16 kelas di `app/Services/` agar controller tetap ramping dan mudah diuji.
- Skema basis data terdiri dari **7 file migrasi terkonsolidasi** yang membangun **53 tabel** beserta indeks komposit strategis (contoh: `idx_mutations_wh_mat_created`, `idx_po_weekly_grouping`, `idx_dist_from_status_created`) untuk menjaga performa kueri laporan.

## 4.2 Implementasi Modul-Modul Utama
1. **Keamanan & RBAC:** Implementasi 9 role kanonikal melalui `RolePermissionDefinitions` + Spatie Permission, dilengkapi middleware `EnsureNotReadOnlyOwner` untuk mengunci role `Owner` agar tidak dapat melakukan request `POST/PUT/PATCH/DELETE` operasional.
2. **Pengadaan & Multi-PO:** `PurchaseOrderController` mendukung pemecahan PR ke multi-PO, jadwal pengiriman bertahap (`po_delivery_schedules`), import item Excel (`PurchaseOrderItemTemplateExport`), serta pencetakan ganda (PO Resmi vs PO Lapangan/Blind).
3. **Logistik & Stok In-Transit:** `DistributionService` dan `GoodsReceiptService` mengintegrasikan `StockService::deductStock` / `addStock` dengan pelacakan `qty_in_transit` serta pencatatan selisih ke `TransitLossService`.
4. **Nota Harian, Buku Catatan & Kas Proyek:** `PurchaseReceiptController`, `ProjectMaterialNoteController`, `PaymentController`, dan `ProjectBalanceRequestController` mengelola belanja tunai lapangan, pemotongan `projects.operational_balance`, riwayat `project_balance_logs`, hingga unggah bukti transfer melalui rute terproteksi `secure-attachments/{path}`.
5. **Antarmuka & Pelaporan:** 100+ tampilan Blade (`resources/views/`), 12 kelas export Excel (`app/Exports/`), serta cetakan PDF via DomPDF.

## 4.3 Hasil Pengujian & Temuan Teknis
- **Pengujian Otomatis (`php artisan test`):**
  - Pada eksekusi parsial (dibatalkan sebelum tuntas pada `pt_arsikon_test`), unit test (`ExampleTest`, `SafeQueryTest`, `SecurityHeadersTest`) tercatat **PASS**.
  - Ditemukan 3 kegagalan pada `AdminPoFinanceApprovalAndExcelImportTest` terkait alur approval/top-up saldo kas yang perlu diselaraskan dengan pembaruan kebijakan UI terbaru. **Status keseluruhan test suite: PERLU EKSEKUSI ULANG HINGGA TUNTAS.**
- **Temuan Teknis Lainnya (dari `09-technical-findings.md`):**
  - Rute `units.*` terdaftar di `routes/web.php`, namun `UnitController.php` belum ada.
  - `SupplierController` merujuk pada view `suppliers.{index,create,show}`, namun direktori `resources/views/suppliers/` belum ditemukan.
  - Terdapat duplikasi service unggah (`SecureFileUploadService` dan `SecureUploadService`).
