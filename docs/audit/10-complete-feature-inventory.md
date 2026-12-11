# 10 — Complete Feature Inventory: PT Arsikon Cipta Karya

> **Status Audit:** Read-Only Source Code Investigation  
> **Sumber Verifikasi:** `routes/web.php`, `app/Http/Controllers/*.php`, `app/Services/*.php`, `app/Console/Commands/*.php`, `resources/views/`  

---

## Ringkasan Inventaris Fitur Berdasarkan Domain

### 1. Autentikasi, Sesi & Keamanan
- Registrasi, Login, Logout, Lupa/Reset Password, Verifikasi Email, Konfirmasi Password (Laravel Breeze + rate limiting khusus).
- Proteksi sesi tunggal (`auth.session`), header keamanan (`SecurityHeaders`), anti-DDoS (`DdosProtection` + halaman `errors/429.blade.php`), dan audit log keamanan (`security_logs` + `SecurityAuditCommand`).
- Penguncian mode *read-only* untuk `Owner` (`EnsureNotReadOnlyOwner`).
- Akses berkas lampiran/bukti secara privat (`SecureAttachmentController@show`).

### 2. Multi-Gudang & Dashboard Dinamis
- Workspace Switcher (`POST /workspace/switch`) dengan penyimpanan sesi `active_warehouse_id`.
- 4 varian Dashboard berbasis peran (`DashboardMetricService` + `dashboard/partials/*`):
  1. `management-executive` (`Owner`, `Admin Pusat`)
  2. `procurement-center` (`Admin Pengadaan`)
  3. `site-purchasing` (`Admin Pengadaan Proyek`)
  4. `warehouse-logistics` (Gudang Pusat/Proyek & Teknis)

### 3. Master Data & Inventaris
- Manajemen Material (`materials.*`: SKU, kategori, merek, ukuran, `min_stock_central`, `incoming_stages`).
- Manajemen Alat (`tools.*`: kategori, status stok total/tersedia/dipinjam/maintenance/rusak).
- Manajemen Kategori (`categories.*`), Satuan (`units.*`), Supplier (`suppliers.*`).
- Monitoring Inventori per gudang (`inventory.index`) dengan 4 kartu ringkasan stok, filter, dan penyesuaian stok (`inventory.adjust`) yang mencatat `stock_mutations`.

### 4. Permintaan Material & Pengadaan Resmi
- **Material Requests (`material-requests.*`):** Pengajuan PO Lapangan, cek stok real-time (`stock/{material}`), approval/reject, dan cetak PDF.
- **Procurement Requests (`procurements.*`):** Pengajuan pembelian resmi, approval/reject.
- **Purchase Orders (`purchase-orders.*`):** Pembuatan PO resmi (dari PR/MR atau langsung), import item via template Excel (`PurchaseOrderItemTemplateExport`), jadwal pengiriman bertahap (`po_delivery_schedules`), approval (anti self-approval), pengiriman (`send`), pembatalan (`cancel`), penutupan (`close`), cetak ganda (PO Resmi vs Blind PO), serta laporan & export Excel mingguan.

### 5. Logistik, Distribusi, Penerimaan & Kerugian Transit
- **Distributions (`distributions.*`):** Pembuatan Surat Jalan antar-gudang, pengiriman (`ship`, memotong stok asal & mengisi `qty_in_transit`), konfirmasi penerimaan (`receive`), dan cetak Surat Jalan.
- **Goods Receipts (`goods-receipts.*`):** Pemantauan jadwal kedatangan (`scheduled-incoming`), pengambilan item PO/MR otomatis, konfirmasi penerimaan barang (update stok & status PO), cetak bukti GR.
- **Transit Losses (`transit-losses.*`):** Pencatatan selisih/kerusakan barang saat transit beserta unggah bukti dan alur persetujuan klaim.

### 6. Operasional Lapangan (Pemakaian, Alat, Log Harian)
- **Material Usages (`material-usages.*`):** Pencatatan pemakaian material ke bagian pekerjaan, pembatalan dengan pemulihan stok, cetak bon pemakaian.
- **Tool Assignments (`tool-assignments.*`):** Peminjaman alat proyek, approval, penolakan, pembatalan, dan pengembalian dengan inspeksi kondisi (`tool_inspections`: baik/rusak/hilang) serta integrasi maintenance (`maintenances`).
- **Daily Log (`daily-log.*`):** Agregasi harian barang masuk, barang keluar, peminjaman alat, dan neraca material per gudang dan tanggal + cetak PDF.

### 7. Nota Harian, Buku Catatan Proyek & Keuangan
- **Purchase Receipts (`purchase-receipts.*`):** Pencatatan nota belanja harian lapangan, perhitungan otomatis potongan kas / kekurangan saldo (`balance_shortage`), pemrosesan nota menunggu saldo (`process-balance`), laporan & cetak PDF mingguan/bulanan, export Excel mingguan.
- **Project Material Notes (`project-notes.*`):**
  - *Material Ledgers:* Buku catatan material/cor (deposit vs pengiriman).
  - *Project Tool Rentals:* Sewa alat proyek mingguan + log durasi harian.
  - *Project Material Transfers:* Surat jalan mobilisasi barang/alat antar proyek.
  - *Project Bulk Materials:* Catatan ritase material curah (pasir/batu).
- **Payments & Project Balance Requests (`payments.*`, `project-balance-requests.*`):** Pembayaran PO/termin, top-up saldo proyek, pengajuan kas lapangan (beserta tanda tangan digital/nama penanda tangan), approval/reject pengajuan kas, unggah & unduh bukti transfer terproteksi, dan cetak formulir pengajuan kas.

### 8. Notifikasi Realtime, WebPush, PWA & Otomatisasi Console
- Notifikasi in-app (`notifications.*`) dengan komponen glassmorphism & Laravel Reverb private channels.
- WebPush Subscription (`push-subscriptions`) + PWA (`/manifest.json`, `/sw.js`).
- Artisan Scheduler Commands: `CheckLateDeliverySchedules`, `CheckOverdueToolLoans`, `SecurityAuditCommand`, `SyncProcurementPermissions`.
