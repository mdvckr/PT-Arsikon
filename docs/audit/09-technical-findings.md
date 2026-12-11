# 09 — Technical & Security Audit Findings: PT Arsikon Cipta Karya

> **Status Audit:** Read-Only Source Code Investigation  
> **Catatan:** Temuan di bawah ini didasarkan **murni pada inspeksi source code dan log eksekusi parsial** (tidak ada perubahan kode/konfigurasi yang dilakukan).  

---

## 1. Ringkasan Kekuatan Arsitektur & Keamanan yang Sudah Diterapkan

1. **Perlindungan Lapis HTTP & Anti-DDoS (`app/Http/Kernel.php`):**
   - Global middleware mencakup `SecurityHeaders`, `DdosProtection`, `TrustProxies`, dan `ValidatePostSize`.
   - Rate limiting khusus pada endpoint autentikasi (`login`, `forgot_password`, `reset_password`, `verification`, dan `register`).
2. **RBAC Granular & Read-Only Owner Guard (`RolePermissionDefinitions.php`, `EnsureNotReadOnlyOwner.php`):**
   - 9 role kanonikal dengan pemisahan tugas (*Separation of Duties*), anti self-approval pada `PurchaseOrderController@approve`, dan pemblokiran seluruh mutasi HTTP non-GET untuk role `Owner`.
3. **Integritas Transaksi Stok (`StockService.php`, `ToolInventoryService.php`):**
   - Penambahan dan pengurangan stok dibungkus `DB::transaction()` dengan `lockForUpdate()`, validasi invarian (`validateInvariants()`), serta pencatatan ledger `stock_mutations`.
4. **Keamanan Unggah & Akses Berkas Privat (`SecureUploadService.php`, `SecureFileUploadService.php`, `SecureAttachmentController.php`):**
   - Penolakan ekstensi berbahaya (`.php`, `.phar`, `.phtml`, `.exe`, `.svg`, dll.), validasi MIME type, serta penyajian lampiran melalui rute terautentikasi `/secure-attachments/{path}`.
5. **Audit Trail & Monitoring:**
   - Tabel `security_logs` + `SecurityLogger` + `SecurityAuditCommand`, serta `document_counters` untuk penomoran dokumen berurutan.

---

## 2. Temuan Teknis, Ketidaksesuaian & Area Perbaikan

| ID | Kategori | Lokasi Terverifikasi | Temuan Aktual | Dampak / Status |
|---|---|---|---|---|
| **F-01** | **Broken Route / Missing Controller** | `routes/web.php` (`Route::resource('units', UnitController::class)`) | File `app/Http/Controllers/UnitController.php` **tidak ditemukan** di repositori. | Akses ke rute `/units/*` akan memicu `Target class [App\Http\Controllers\UnitController] does not exist`. |
| **F-02** | **Missing Views** | `app/Http/Controllers/SupplierController.php` (`index`, `create`, `show`) | Controller me-return `view('suppliers.index')`, `view('suppliers.create')`, dan `view('suppliers.show')`, namun direktori `resources/views/suppliers/` **tidak ditemukan**. | Akses halaman web `/suppliers` akan memicu `View [suppliers.index] not found`. |
| **F-03** | **Duplikasi Service Upload** | `app/Services/SecureFileUploadService.php` vs `app/Services/SecureUploadService.php` | Terdapat dua service upload berbeda yang melayani fungsi serupa (validasi & penyimpanan berkas aman). | Berpotensi menimbulkan inkonsistensi aturan validasi ukuran/tipe berkas antar modul. |
| **F-04** | **Redundansi & Inkonsistensi Pengecekan Role** | `app/Policies/PurchaseOrderPolicy.php`, `PurchaseReceiptPolicy.php`, `resources/views/layouts/app.blade.php` | Ditemukan duplikasi literal string role dalam array `hasAnyRole(['Admin Pengadaan Proyek', 'Admin Pengadaan Proyek', ...])` dan perbedaan daftar role legacy (`admin_pusat`, `Super Admin`, `Admin`) yang tidak semuanya tercantum di `RolePermissionDefinitions::ROLE_PERMISSIONS`. | Menyulitkan pemeliharaan RBAC apabila ada perubahan nama/penambahan role baru. |
| **F-05** | **Kegagalan Sebagian Automated Test (Log Parsial)** | `tests/Feature/AdminPoFinanceApprovalAndExcelImportTest.php` | Pada eksekusi `php artisan test` (yang dibatalkan sebelum selesai), unit test (`ExampleTest`, `SafeQueryTest`, `SecurityHeadersTest`) tercatat `PASS`, namun 3 kasus uji di `AdminPoFinanceApprovalAndExcelImportTest` tercatat `FAIL` (*only admin po can approve or reject balance request...*, *admin po can self topup balance directly*, *admin pusat and owner see read only status...*). | **PERLU VERIFIKASI ULANG:** Kemungkinan besar terkait perubahan bisnis/UI terbaru pada fitur Top-Up & Pengajuan Kas di modul Keuangan (`payments`). |
| **F-06** | **Artefak Metodologi Scrum** | `README.md`, `docs/PERUBAHAN.md` | `README.md` menyatakan penggunaan Agile Scrum, namun `docs/PERUBAHAN.md` hanya berisi log task teknis (`T1`–`T18`) tanpa Product Backlog, Sprint Planning, Burndown, atau Retrospective. | **BELUM DITEMUKAN / PERLU KONFIRMASI** untuk keperluan bukti proses Scrum akademik. |
| **F-07** | **Sidebar Visibilitas `Buku Catatan Proyek`** | `resources/views/layouts/app.blade.php` (baris 2141–2143) | Link `project-notes.index` di grup `PENGADAAN` tidak dibungkus directive `@can(...)` spesifik, hanya bergantung pada `$canPengadaan`. | Semua role yang lolos `$canPengadaan` otomatis melihat menu tersebut di sidebar. |

---

## 3. Rekomendasi Tindak Lanjut (Non-Destruktif / Untuk Tim Pengembang)

1. Lengkapi `UnitController` & `resources/views/units/` serta `resources/views/suppliers/` (atau hapus rute yang tidak digunakan apabila pengelolaan satuan/supplier dilakukan inline).
2. Konsolidasikan `SecureFileUploadService` dan `SecureUploadService` menjadi satu service tunggal.
3. Bersihkan duplikasi array role pada `Policies` dan `layouts/app.blade.php` dengan merujuk pada konstanta terpusat di `RolePermissionDefinitions`.
4. Perbarui skenario uji pada `AdminPoFinanceApprovalAndExcelImportTest` agar selaras dengan kebijakan bisnis terbaru (penghapusan aksi top-up mandiri jika memang sudah ditiadakan), lalu jalankan ulang `php artisan test` hingga tuntas.
