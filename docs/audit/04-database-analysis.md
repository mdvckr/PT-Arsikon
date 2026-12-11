# 04 — Database Schema & ERD Analysis: PT Arsikon Cipta Karya

> **Status Audit:** Read-Only Source Code Investigation  
> **Sumber Verifikasi:** 7 File Migrasi Terkonsolidasi (`database/migrations/2026_01_01_000001` s.d. `000007`) & daftar Model di `app/Models/`  

---

## 1. Ringkasan Skema Database

Database aplikasi dikonsolidasikan ke dalam **7 file migrasi** yang mencakup **53 tabel** (termasuk tabel infrastruktur Laravel, Spatie Permission, WebPush, Master Data, Operasional Gudang, Pengadaan & Keuangan, Logistik Lapangan, dan Catatan Proyek).

| File Migrasi | Domain | Jumlah Tabel |
|---|---|---|
| `000001_create_core_identity_tables.php` | Identitas, Auth, RBAC Spatie, Queue, Cache, Sessions | 15 |
| `000002_create_master_data_tables.php` | Proyek, Gudang, Akses Gudang, Kategori, Satuan, Supplier, Material, Alat | 8 |
| `000003_create_inventory_operations_tables.php` | Stok Material, Mutasi Stok, Stok Alat, Permintaan Material, Pemakaian Material | 7 |
| `000004_create_procurement_purchasing_tables.php` | PR, PO, Jadwal Pengiriman, Goods Receipt, Nota Harian, Pembayaran, Kas Proyek | 13 |
| `000005_create_field_operations_logistics_tables.php` | Peminjaman Alat, Inspeksi, Maintenance, Distribusi/Surat Jalan, Kerugian Transit | 7 |
| `000006_create_audit_system_tables.php` | Penomoran Dokumen, Log Keamanan, WebPush Subscriptions | 3 |
| `000007_create_project_notes_and_logistics_tables.php` | Buku Catatan Material/Cor, Sewa Alat Proyek, Transfer Antar-Proyek, Material Curah | 8 |

---

## 2. Daftar Tabel, Kunci, dan Status Enum per Domain

### A. Core Identity & Infrastructure (`000001` & `000006`)
- **`users`**: `id` (PK), `name`, `email` (UNIQUE), `profile_photo_path`, `email_verified_at`, `password`, `is_active`, `remember_token`.
- **`roles`**, **`permissions`**, **`model_has_roles`**, **`model_has_permissions`**, **`role_has_permissions`** (Spatie Permission).
- **`notifications`** (UUID PK, polymorphic `notifiable`), **`push_subscriptions`** (`subscribable` morph, `endpoint` UNIQUE), **`document_counters`** (`type`, `year` UNIQUE, `last_number`), **`security_logs`** (`event`, `severity` enum: `info|warning|critical`, `user_id` FK nullable).
- Tabel standar Laravel: `password_reset_tokens`, `failed_jobs`, `personal_access_tokens`, `jobs`, `job_batches`, `sessions`, `cache`, `cache_locks`.

### B. Master Data & Multi-Warehouse (`000002`)
- **`projects`**: `code` (UNIQUE), `name`, `status` (`planning|active|completed|on_hold`), `operational_balance` (decimal 15,2), `start_date`, `end_date`.
- **`warehouses`**: `project_id` (FK -> `projects`), `code` (UNIQUE), `name`, `type` (`central|project`), `is_central`, `is_active`.
- **`user_warehouses`**: `user_id` (FK), `warehouse_id` (FK), `role_in_warehouse`, UNIQUE(`user_id`, `warehouse_id`).
- **`categories`**: `code` (UNIQUE), `name`, `type` (`material|tool`).
- **`units`**: `code` (UNIQUE), `name`, `is_decimal`.
- **`suppliers`**: `code` (UNIQUE), `name`, `contact_person`, `phone`, `email`, `is_active`.
- **`materials`**: `category_id` (FK), `supplier_id` (FK nullable), `unit_id` (FK), `sku` (UNIQUE), `name`, `brand`, `size`, `type`, `min_stock_central`, `incoming_stages` (JSON), `is_active`. Index: `idx_materials_category_active`, `idx_materials_active_name`.
- **`tools`**: `category_id` (FK), `supplier_id` (FK nullable), `current_warehouse_id` (FK), `owner_warehouse_id` (FK), `code` (UNIQUE), `name`, `stock_total`, `stock_available`, `stock_borrowed`, `stock_maintenance`, `stock_damaged`, `incoming_stages` (JSON), `is_active`.

### C. Inventory & Warehouse Operations (`000003`)
- **`inventories`**: UNIQUE(`warehouse_id`, `material_id`), `quantity`, `min_stock`, `qty_allocated`, `qty_in_transit`.
- **`stock_mutations`**: `warehouse_id`, `material_id`, `reference_type`, `reference_id`, `qty_change`, `qty_balance_after`, `created_by_user_id`. Index: `idx_mutations_wh_mat_created`.
- **`tool_inventories`**: UNIQUE(`warehouse_id`, `tool_id`), `stock_total`, `stock_available`, `stock_borrowed`, `stock_maintenance`, `stock_damaged`.
- **`material_requests`**: `request_number` (UNIQUE), `from_warehouse_id`, `to_warehouse_id`, `requested_by_user_id`, `approved_by_user_id`, `status` (`draft|submitted|approved|partially_fulfilled|fulfilled|rejected|cancelled`).
- **`material_request_items`**: `material_request_id` (FK), `item_type` (`material|tool`), `material_id`, `tool_id`, `category_id`, `fulfillment` (`stock|purchase`), `qty_requested`, `qty_approved`, `qty_ordered`, `qty_in_transit`, `qty_received`, `qty_fulfilled`, `qty_issued`.
- **`material_usages`**: `usage_number` (UNIQUE), `warehouse_id`, `project_id`, `material_request_id`, `issued_by_user_id`, `recipient_name`, `job_section`, `usage_date`, `status` (`completed|cancelled`).
- **`material_usage_items`**: `material_usage_id`, `material_id`, `custom_item_name`, `quantity`.

### D. Procurement, Purchasing & Keuangan Proyek (`000004`)
- **`procurement_requests` & `procurement_request_items`**: `pr_number` (UNIQUE), `requested_by`, `material_request_id`, `status` (`draft|submitted|approved|rejected|po_created|partially_ordered|fully_ordered`), `approved_by`.
- **`purchase_orders` & `purchase_order_items`**: `po_number` (UNIQUE), `procurement_request_id`, `material_request_id`, `supplier_id`, `delivery_warehouse_id`, `created_by`, `approved_by`, `status` (`draft|approved|sent|partial_received|received|cancelled|closed`), `risk_bearer` (`vendor|buyer`), `order_date`, `week_number`, `month`, `year`, `iso_week`, `total_amount`, `paid_amount`, `payment_condition`, `dp_amount`, `attachment_path`. Index: `idx_po_weekly_grouping`, `idx_po_iso_week`.
- **`po_delivery_schedules`**: `purchase_order_item_id`, `stage_label`, `planned_date`, `planned_qty`, `received_qty`, `warehouse_id`, `status` (`planned|partial|received|cancelled`), `late_notified_at`.
- **`goods_receipts` & `goods_receipt_items`**: `receipt_number` (UNIQUE), `purchase_order_id`, `material_request_id`, `status` (default `draft`), `supplier_id`, `warehouse_id`, `received_by_user_id`, `confirmed_by`. Item melacak `qty_shipped`, `qty_received`, `qty_damaged`, `qty_missing`, `missing_status` (`none|unresolved|resolved|confirmed_lost`).
- **`purchase_receipts` & `purchase_receipt_items`**: Nota pembelian harian lapangan (`purchase_order_id`, `project_id`, `supplier_id`, `receipt_number`, `receipt_date`, `image_path`, `total_amount`, `balance_shortage`, `payment_status`, `processed_at`, `processed_by`, `payment_source`, `created_by`).
- **`payments` & `payment_items`**: `payment_number` (UNIQUE), `purchase_order_id`, `project_id`, `created_by`, `verified_by`, `status` (`draft|pending|verified|rejected`), `payment_type`, `amount`, `balance_before`, `balance_after`, `proof_file`.
- **`project_balance_logs`**: `project_id`, `user_id`, `payment_id`, `type` (`topup`, `payment_deduction`, `adjustment`), `amount`, `balance_before`, `balance_after`.
- **`project_balance_requests` & `project_balance_request_items`**: `request_number` (UNIQUE nullable), `project_id`, `requested_by`, `amount`, `purpose`, `urgency`, `status`, `approved_by`, `transfer_proof_path`, `payment_id`, `signer_requester`, `signer_site_manager`, `signer_approver`.

### E. Field Operations, Tools & Logistics (`000005`)
- **`tool_loans`**: `loan_number` (UNIQUE), `from_warehouse_id`, `assigned_by_user_id`, `borrower_user_id`, `approved_by_user_id`, `status` (`pending|active|returned|overdue|lost|rejected|cancelled`).
- **`tool_assignments`**: `tool_loan_id`, `assignment_number` (UNIQUE), `tool_id`, `from_warehouse_id`, `to_warehouse_id`, `status`.
- **`tool_inspections`**: `tool_assignment_id`, `tool_id`, `inspected_by_user_id`, `condition` (`good|damaged|lost`), `action_taken` (`returned_to_stock|sent_to_maintenance|scrapped`).
- **`maintenances`**: `maintenance_number` (UNIQUE), `tool_id`, `reported_by_user_id`, `status` (`scheduled|in_progress|completed|cancelled`).
- **`distributions` & `distribution_items`**: `distribution_number` (UNIQUE), `surat_jalan`, `material_request_id`, `from_warehouse_id`, `to_warehouse_id`, `status` (`draft|in_transit|completed|cancelled`). Index: `idx_dist_from_status_created`, `idx_dist_to_status_created`.
- **`transit_losses`**: Referensi opsional ke `distribution`, `goods_receipt`, `purchase_order`, `material`, `tool`; `status` (`recorded|claim_filed|recovered|written_off`), `evidence_path`, `recorded_by`, `approved_by`.

### F. Buku Catatan Proyek & Logistik Lapangan (`000007`)
- **`material_ledgers` & `material_ledger_entries`**: Buku catatan material (misal Cor Readymix), deposit volume, pengiriman, batch color.
- **`project_tool_rentals` & `project_tool_rental_logs`**: Sewa alat proyek mingguan & log durasi harian.
- **`project_material_transfers` & `project_material_transfer_items`**: Surat jalan mobilisasi/pemindahan barang antar proyek.
- **`project_bulk_materials` & `project_bulk_material_items`**: Catatan ritase material curah (pasir, batu, dll.).

---

## 3. Entity-Relationship Diagram (Mermaid ERD)

```mermaid
erDiagram
    USERS ||--o{ USER_WAREHOUSES : "assigned_to"
    WAREHOUSES ||--o{ USER_WAREHOUSES : "has_members"
    PROJECTS ||--o{ WAREHOUSES : "owns"

    CATEGORIES ||--o{ MATERIALS : "categorizes"
    UNITS ||--o{ MATERIALS : "measures"
    SUPPLIERS ||--o{ MATERIALS : "supplies"
    CATEGORIES ||--o{ TOOLS : "categorizes"
    WAREHOUSES ||--o{ TOOLS : "holds"

    WAREHOUSES ||--o{ INVENTORIES : "stores"
    MATERIALS ||--o{ INVENTORIES : "stocked_in"
    WAREHOUSES ||--o{ STOCK_MUTATIONS : "logs"
    MATERIALS ||--o{ STOCK_MUTATIONS : "tracked_by"
    WAREHOUSES ||--o{ TOOL_INVENTORIES : "stores"
    TOOLS ||--o{ TOOL_INVENTORIES : "stocked_in"

    WAREHOUSES ||--o{ MATERIAL_REQUESTS : "from_or_to"
    USERS ||--o{ MATERIAL_REQUESTS : "requests_approves"
    MATERIAL_REQUESTS ||--|{ MATERIAL_REQUEST_ITEMS : "contains"
    MATERIAL_REQUESTS ||--o{ DISTRIBUTIONS : "fulfilled_by"
    DISTRIBUTIONS ||--|{ DISTRIBUTION_ITEMS : "contains"
    DISTRIBUTIONS ||--o{ TRANSIT_LOSSES : "reports"

    MATERIAL_REQUESTS ||--o{ PROCUREMENT_REQUESTS : "triggers"
    PROCUREMENT_REQUESTS ||--|{ PROCUREMENT_REQUEST_ITEMS : "contains"
    PROCUREMENT_REQUESTS ||--o{ PURCHASE_ORDERS : "converted_to"
    SUPPLIERS ||--o{ PURCHASE_ORDERS : "receives"
    PURCHASE_ORDERS ||--|{ PURCHASE_ORDER_ITEMS : "contains"
    PURCHASE_ORDER_ITEMS ||--o{ PO_DELIVERY_SCHEDULES : "scheduled_in"

    PURCHASE_ORDERS ||--o{ GOODS_RECEIPTS : "received_via"
    MATERIAL_REQUESTS ||--o{ GOODS_RECEIPTS : "received_via"
    GOODS_RECEIPTS ||--|{ GOODS_RECEIPT_ITEMS : "contains"
    GOODS_RECEIPTS ||--o{ TRANSIT_LOSSES : "reports"

    PROJECTS ||--o{ PURCHASE_RECEIPTS : "spends_on"
    PURCHASE_RECEIPTS ||--|{ PURCHASE_RECEIPT_ITEMS : "contains"
    PROJECTS ||--o{ PAYMENTS : "tracks"
    PURCHASE_ORDERS ||--o{ PAYMENTS : "paid_by"
    PAYMENTS ||--o{ PAYMENT_ITEMS : "splits_into"
    PROJECTS ||--o{ PROJECT_BALANCE_LOGS : "mutates_balance"
    PROJECTS ||--o{ PROJECT_BALANCE_REQUESTS : "requests_cash"
    PROJECT_BALANCE_REQUESTS ||--|{ PROJECT_BALANCE_REQUEST_ITEMS : "details"

    WAREHOUSES ||--o{ MATERIAL_USAGES : "issues"
    MATERIAL_USAGES ||--|{ MATERIAL_USAGE_ITEMS : "consumes"
    TOOL_LOANS ||--o{ TOOL_ASSIGNMENTS : "groups"
    TOOLS ||--o{ TOOL_ASSIGNMENTS : "loaned_via"
    TOOL_ASSIGNMENTS ||--o{ TOOL_INSPECTIONS : "inspected_by"
    TOOLS ||--o{ MAINTENANCES : "serviced_in"

    PROJECTS ||--o{ MATERIAL_LEDGERS : "records"
    MATERIAL_LEDGERS ||--|{ MATERIAL_LEDGER_ENTRIES : "logs"
    PROJECTS ||--o{ PROJECT_TOOL_RENTALS : "rents"
    PROJECT_TOOL_RENTALS ||--|{ PROJECT_TOOL_RENTAL_LOGS : "logs"
    PROJECTS ||--o{ PROJECT_MATERIAL_TRANSFERS : "mobilizes"
    PROJECT_MATERIAL_TRANSFERS ||--|{ PROJECT_MATERIAL_TRANSFER_ITEMS : "items"
    PROJECTS ||--o{ PROJECT_BULK_MATERIALS : "records"
    PROJECT_BULK_MATERIALS ||--|{ PROJECT_BULK_MATERIAL_ITEMS : "deliveries"
```
