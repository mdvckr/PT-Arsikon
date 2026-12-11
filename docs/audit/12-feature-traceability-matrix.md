# 12 — Feature Traceability Matrix: PT Arsikon Cipta Karya

> **Status Audit:** Read-Only Source Code Investigation  
> **Tujuan:** Memetakan ketertelusuran (*end-to-end traceability*) dari Fitur -> Route -> Controller -> Service/Policy -> Tabel Database -> View/Export.  

| Fitur | Route Utama | Controller | Service / Policy | Tabel Utama | View / Print / Export |
|---|---|---|---|---|---|
| **Dashboard** | `dashboard` | `DashboardController` | `DashboardMetricService` | `inventories`, `purchase_orders`, `purchase_receipts`, `material_requests`, `projects` | `dashboard.blade.php` + 4 `dashboard/partials/*` |
| **Workspace Switcher** | `workspace.switch` | `WorkspaceController` | `EnsureActiveWorkspace` | `warehouses`, `user_warehouses` | `layouts/app.blade.php` |
| **Profil Pengguna** | `profile.*` | `ProfileController` | — | `users` | `profile/edit.blade.php` |
| **Master Material** | `materials.*` | `MaterialController` | — | `materials`, `categories`, `units`, `suppliers` | `materials/{index,create,edit,show}` |
| **Master Alat** | `tools.*` | `ToolController` | — | `tools`, `categories`, `warehouses` | `tools/{index,create,edit,show}` |
| **Master Kategori** | `categories.*` | `CategoryController` | — | `categories` | `categories/index.blade.php` |
| **Master Satuan & Supplier** | `units.*`, `suppliers.*` | `UnitController`, `SupplierController` | — | `units`, `suppliers` | *Tidak ada folder view khusus (perlu konfirmasi UI modal/redirect)* |
| **Inventori & Adjustment** | `inventory.index`, `inventory.adjust` | `InventoryController` | `StockService`, `ToolInventoryService` | `inventories`, `tool_inventories`, `stock_mutations` | `inventory/index.blade.php` |
| **PO Lapangan (MR)** | `material-requests.*` | `MaterialRequestController` | `MaterialRequestService` | `material_requests`, `material_request_items` | `material-requests/{index,create,edit,show,print}` |
| **Pengadaan (PR)** | `procurements.*` | `ProcurementController` | — | `procurement_requests`, `procurement_request_items` | `procurement/{index,create,show}` |
| **Purchase Order (PO)** | `purchase-orders.*` | `PurchaseOrderController` | `PurchaseOrderPolicy`, `DocumentNumberService` | `purchase_orders`, `purchase_order_items`, `po_delivery_schedules` | `purchase-orders/{index,create,edit,show,print,print-weekly,print-weekly-pdf}` + Excel |
| **Distribusi / Surat Jalan** | `distributions.*` | `DistributionController` | `DistributionService`, `StockService` | `distributions`, `distribution_items` | `distributions/{index,create,show,print}` |
| **Penerimaan Barang (GR)** | `goods-receipts.*` | `GoodsReceiptController` | `GoodsReceiptService`, `StockService`, `ToolInventoryService` | `goods_receipts`, `goods_receipt_items` | `goods-receipts/{index,create,edit,show,print}` |
| **Kerugian Transit** | `transit-losses.*` | `TransitLossController` | `TransitLossService` | `transit_losses` | `transit-losses/index.blade.php` |
| **Pemakaian Material** | `material-usages.*` | `MaterialUsageController` | `MaterialUsageService`, `MaterialUsagePolicy`, `StockService` | `material_usages`, `material_usage_items`, `stock_mutations` | `material-usages/{index,create,show,print}` |
| **Log Harian Proyek** | `daily-log.*` | `DailyLogController` | `DailyLogService` | Agregasi (`distributions`, `goods_receipts`, `material_usages`, `tool_assignments`, `stock_mutations`) | `daily-log/{index,print}` |
| **Peminjaman Alat** | `tool-assignments.*` | `ToolAssignmentController` | `ToolManagementService`, `ToolInventoryService` | `tool_loans`, `tool_assignments`, `tool_inspections`, `maintenances` | `tool-assignments/{index,create,show}` |
| **Nota Pembelian Harian** | `purchase-receipts.*` | `PurchaseReceiptController` | `PurchaseReceiptPolicy`, `SecureFileUploadService` | `purchase_receipts`, `purchase_receipt_items`, `projects`, `project_balance_logs` | `purchase-receipts/{index,create,show,print,print-report}` + Excel |
| **Buku Catatan Proyek** | `project-notes.*` | `ProjectMaterialNoteController` | `MaterialLedgerService` | `material_ledgers`, `material_ledger_entries`, `project_tool_rentals`, `project_tool_rental_logs`, `project_material_transfers`, `project_material_transfer_items`, `project_bulk_materials`, `project_bulk_material_items` | `project-notes/{index,show,show-bulk,rental-show,transfer-show,print*}` + Excel |
| **Keuangan & Pembayaran** | `payments.*` | `PaymentController` | `SecureFileUploadService` | `payments`, `payment_items`, `project_balance_logs`, `projects` | `payments/{index,show}` |
| **Pengajuan Kas Proyek** | `project-balance-requests.*`, `payments.balance-requests.*` | `ProjectBalanceRequestController`, `PaymentController` | `SecureAttachmentController` | `project_balance_requests`, `project_balance_request_items`, `project_balance_logs` | `balance-requests/{index,create,show,print}`, `payments/{balance-requests,print-balance-request}` |
| **Admin: Users & Roles** | `users.*`, `roles.*` | `UserController`, `RoleController` | `RolePolicy` | `users`, `roles`, `permissions`, `user_warehouses` | `users/{index,create,edit,show}`, `roles/index` |
| **Admin: Gudang & Proyek** | `warehouses.*`, `projects.*` | `WarehouseController`, `ProjectController` | — | `warehouses`, `projects` | `warehouses/{index,create,edit}`, `projects/{index,create,edit}` |
| **Notifikasi & Push** | `notifications.*`, `push.*` | `NotificationController`, `PushSubscriptionController` | `NotificationHelper`, `RequestSubmitted` | `notifications`, `push_subscriptions` | `notifications/index`, `components/notification/*` |
