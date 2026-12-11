# 06 — Module Analysis: PT Arsikon Cipta Karya

> **Status Audit:** Read-Only Source Code Investigation  
> **Sumber Verifikasi:** `app/Http/Controllers/*.php`, `app/Services/*.php`, `app/Models/*.php`, `routes/web.php`  

---

## 1. Peta Modul Sistem (14 Modul Fungsional)

Sistem informasi PT Arsikon Cipta Karya terbagi menjadi **14 modul fungsional utama** yang saling terintegrasi melalui database multi-gudang dan service layer:

### Modul 1: Autentikasi, Profil & Workspace Switching
- **Controllers:** `Auth\*` (7 controller Breeze), `ProfileController`, `WorkspaceController`
- **Middleware:** `EnsureActiveWorkspace`, `EnsureNotReadOnlyOwner`, `auth.session`
- **Fungsi:** Login/registrasi/reset password/verifikasi email dengan rate limiting, manajemen foto profil, serta perpindahan gudang aktif (`POST /workspace/switch`) ke sesi `active_warehouse_id`.

### Modul 2: Dashboard & Monitoring Eksekutif
- **Controller:** `DashboardController`
- **Service:** `DashboardMetricService` (`getProcurementCenterMetrics`, `getSitePurchasingMetrics`, `getWarehouseMetrics`, `getExecutiveMetrics`)
- **Fungsi:** Menyajikan ringkasan KPI spesifik peran (Pengadaan Pusat, Pengadaan Proyek, Gudang Pusat/Proyek, dan Eksekutif `Owner`/`Admin Pusat`).

### Modul 3: Master Data (Material, Alat, Supplier, Kategori, Satuan)
- **Controllers:** `MaterialController`, `ToolController`, `SupplierController`, `CategoryController`, `UnitController`
- **Models:** `Material`, `Tool`, `Supplier`, `Category`, `Unit`
- **Fungsi:** Pengelolaan katalog material (SKU unik, merek, ukuran, `min_stock_central`), katalog alat, data vendor/supplier, kategori (`material`/`tool`), dan satuan (`is_decimal`).

### Modul 4: Inventaris & Mutasi Stok
- **Controller:** `InventoryController`
- **Services:** `StockService` (`addStock`, `deductStock` dengan `DB::transaction` + `lockForUpdate` + `validateInvariants`), `ToolInventoryService`
- **Models:** `Inventory`, `ToolInventory`, `StockMutation`
- **Fungsi:** Memantau stok per gudang (`quantity`, `min_stock`, `qty_allocated`, `qty_in_transit`), pencatatan ledger `stock_mutations`, dan penyesuaian stok (`POST /inventory/adjust`).

### Modul 5: Permintaan Material Proyek (PO Lapangan / Material Request)
- **Controller:** `MaterialRequestController`
- **Service:** `MaterialRequestService` (`createRequest`, `updateRequest`, `approveRequest`, `rejectRequest`, `cancelRequest`, `getScopedRequestsQuery`)
- **Models:** `MaterialRequest`, `MaterialRequestItem`
- **Fungsi:** Pengajuan kebutuhan material/alat proyek (`draft` -> `submitted` -> `approved`/`rejected`/`cancelled` -> `partially_fulfilled`/`fulfilled`), pengecekan stok gudang (`checkStock`), dan pembedaan pemenuhan (`stock` vs `purchase`).

### Modul 6: Pengadaan & Purchase Order Resmi (Procurement & PO)
- **Controllers:** `ProcurementController`, `PurchaseOrderController`
- **Policy:** `PurchaseOrderPolicy`
- **Models:** `ProcurementRequest`, `ProcurementRequestItem`, `PurchaseOrder`, `PurchaseOrderItem`, `PoDeliverySchedule`
- **Fungsi:**
  - `ProcurementRequest`: Pengajuan pembelian formal (`draft` -> `submitted` -> `approved`/`rejected` -> `po_created`/`partially_ordered`/`fully_ordered`).
  - `PurchaseOrder`: Pembuatan PO resmi, import/template item Excel, pengelompokan mingguan (`week_number`, `iso_week`), penjadwalan pengiriman bertahap (`PoDeliverySchedule`), approval (anti self-approval kecuali Admin Pusat), pengiriman (`send`), pembatalan (`cancel`), penutupan (`close`), serta cetak ganda (PO Resmi vs PO Lapangan/Blind).

### Modul 7: Distribusi & Surat Jalan Antar-Gudang
- **Controller:** `DistributionController`
- **Service:** `DistributionService` (`create`, `ship`, `receive`)
- **Models:** `Distribution`, `DistributionItem`
- **Fungsi:** Pengiriman material/alat dari Gudang Pusat ke Gudang Proyek (`draft` -> `in_transit` -> `completed`/`cancelled`), cetak Surat Jalan, pencatatan pengemudi & armada, serta konfirmasi penerimaan di tujuan.

### Modul 8: Penerimaan Barang (Goods Receipts)
- **Controller:** `GoodsReceiptController`
- **Service:** `GoodsReceiptService` (`processGoodsReceipt`, `create`, `update`, `confirm`, `updatePurchaseOrderStatus`)
- **Models:** `GoodsReceipt`, `GoodsReceiptItem`
- **Fungsi:** Verifikasi penerimaan barang dari PO Vendor atau Material Request, pemantauan jadwal kedatangan (`scheduledIncoming`), pencatatan selisih rusak/hilang (`qty_damaged`, `qty_missing`), serta pembaruan stok dan status PO saat konfirmasi (`confirm`).

### Modul 9: Klaim Kerugian Transit (Transit Losses)
- **Controller:** `TransitLossController`
- **Service:** `TransitLossService` (`recordLoss`, `approveLoss`, `updateClaimStatus`)
- **Model:** `TransitLoss`
- **Fungsi:** Pencatatan dan persetujuan kerugian/kerusakan barang selama pengiriman (`recorded` -> `claim_filed` -> `recovered`/`written_off`) beserta unggah bukti.

### Modul 10: Pemakaian Material & Log Harian Proyek
- **Controllers:** `MaterialUsageController`, `DailyLogController`
- **Services:** `MaterialUsageService` (`createUsage`, `cancelUsage`), `DailyLogService` (`compile`)
- **Policy:** `MaterialUsagePolicy`
- **Models:** `MaterialUsage`, `MaterialUsageItem` (Catatan: `DailyLogService` mengagregasi `Distribution`, `GoodsReceipt`, `MaterialUsage`, `ToolAssignment`, dan `StockMutation` tanpa tabel terpisah).
- **Fungsi:** Pencatatan bon pengeluaran material di lapangan (`completed`/`cancelled`), pembatalan dengan pemulihan stok, serta kompilasi dan cetak Log Harian Proyek per gudang dan tanggal.

### Modul 11: Manajemen & Peminjaman Alat (Tools Lifecycle)
- **Controller:** `ToolAssignmentController`
- **Services:** `ToolInventoryService` (`addStock`, `borrow`, `returnStock`, `returnStockDetailed`, `moveToMaintenance`, `restoreFromMaintenance`), `ToolManagementService`
- **Models:** `ToolLoan`, `ToolAssignment`, `ToolInspection`, `Maintenance`
- **Fungsi:** Peminjaman alat (`pending` -> `active` -> `returned`/`overdue`/`lost`/`rejected`/`cancelled`), persetujuan, inspeksi pengembalian (baik, rusak, hilang), serta pemeliharaan/servis alat.

### Modul 12: Nota Pembelian Harian & Buku Catatan Proyek
- **Controllers:** `PurchaseReceiptController`, `ProjectMaterialNoteController`
- **Service:** `MaterialLedgerService` (`getCalculatedEntries`, `syncLedgerSummary`)
- **Policy:** `PurchaseReceiptPolicy`
- **Models:** `PurchaseReceipt`, `PurchaseReceiptItem`, `MaterialLedger`, `MaterialLedgerEntry`, `ProjectToolRental`, `ProjectToolRentalLog`, `ProjectMaterialTransfer`, `ProjectMaterialTransferItem`, `ProjectBulkMaterial`, `ProjectBulkMaterialItem`
- **Fungsi:**
  - `PurchaseReceipt`: Pencatatan nota belanja harian lapangan, perhitungan subtotal/diskon/ongkir/kekurangan saldo (`balance_shortage`), proses potong kas (`processWaitingBalance`), cetak PDF & export Excel mingguan/bulanan.
  - `ProjectMaterialNote`: 4 sub-buku catatan proyek (Buku Catatan Material/Cor, Sewa Alat Proyek, Surat Jalan Mobilisasi Antar-Proyek, dan Material Curah/Ritase) lengkap dengan export/print.

### Modul 13: Keuangan, Kas Operasional & Pengajuan Kas Proyek
- **Controllers:** `PaymentController`, `ProjectBalanceRequestController`, `SecureAttachmentController`
- **Models:** `Payment`, `PaymentItem`, `ProjectBalanceLog`, `ProjectBalanceRequest`, `ProjectBalanceRequestItem`
- **Fungsi:**
  - Pembayaran PO & transaksi keuangan (`draft` -> `pending` -> `verified`/`rejected`), top-up kas proyek (`topupBalance`), riwayat mutasi saldo (`project_balance_logs`).
  - Pengajuan Kas Lapangan (`ProjectBalanceRequest`): Pengajuan oleh `Admin Pengadaan Proyek`, persetujuan & unggah bukti transfer oleh `Admin Pengadaan` / manajemen pusat, penanda tangan (requester, site manager, approver), serta akses bukti terproteksi melalui `SecureAttachmentController`.

### Modul 14: Administrasi Sistem, Notifikasi Realtime & Keamanan
- **Controllers:** `UserController`, `RoleController`, `WarehouseController`, `ProjectController`, `NotificationController`, `PushSubscriptionController`
- **Services:** `DocumentNumberService`, `NotificationHelper`, `SecureFileUploadService`, `SecureUploadService`, `SecurityLogger`
- **Models:** `User`, `Warehouse`, `UserWarehouse`, `Project`, `DocumentCounter`, `SecurityLog`
- **Fungsi:** CRUD User & Role (dengan proteksi `PROTECTED_ROLES`), manajemen Gudang & Proyek, penomoran dokumen otomatis per tahun (`document_counters`), notifikasi WebSocket (Laravel Reverb) + WebPush PWA, dan logging keamanan (`security_logs`).
