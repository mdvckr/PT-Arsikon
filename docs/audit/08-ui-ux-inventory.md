# 08 — UI/UX & Screen Inventory: PT Arsikon Cipta Karya

> **Status Audit:** Read-Only Source Code Investigation  
> **Sumber Verifikasi:** `resources/views/` (seluruh file `.blade.php`), `app/Exports/*.php`, `resources/js/app.js`  

---

## 1. Arsitektur Tampilan & Komponen UI

1. **Layout Induk:**
   - `layouts/app.blade.php`: Layout utama aplikasi (Sidebar `260px` dengan aksen `#ea580c`, workspace switcher, header notifikasi, SweetAlert2, Alpine.js, GSAP/Lenis).
   - `layouts/guest.blade.php`: Layout halaman autentikasi (login, register, reset password).
   - `layouts/navigation.blade.php`: Navigasi sekunder/header bawaan Breeze.
2. **Komponen Blade (`resources/views/components/`):**
   - Komponen UI dasar: `application-logo`, `auth-session-status`, `danger-button`, `dropdown`, `dropdown-link`, `input-error`, `input-label`, `modal`, `nav-link`, `primary-button`, `responsive-nav-link`, `secondary-button`, `text-input`.
   - Komponen status domain: `project-status-badge`, `warehouse-status-badge`, `warehouse-type-badge`.
   - Komponen notifikasi glassmorphism (`components/notification/`): `glass-badge`, `glass-banner`, `glass-panel`, `glass-stack`, `glass-toast`.
3. **Halaman Error Khusus:**
   - `errors/429.blade.php` (Rate Limit / Anti-DDoS).

---

## 2. Inventaris Halaman per Modul (`resources/views/`)

| Modul | Halaman View (`.blade.php`) | Tampilan Cetak / Export |
|---|---|---|
| **Auth & Profile** | `auth/{login, register, forgot-password, reset-password, verify-email, confirm-password}`, `profile/edit` (+ `partials/*`) | — |
| **Dashboard** | `dashboard.blade.php` + partials: `management-executive`, `procurement-center`, `site-purchasing`, `warehouse-logistics` | — |
| **Inventory** | `inventory/index.blade.php` (4 kartu statistik Quantico-style, filter & tabel stok material/alat) | — |
| **Master Data** | `materials/{index, create, edit, show}`, `tools/{index, create, edit, show}`, `categories/index` | — |
| **Material Requests** | `material-requests/{index, create, edit, show}` | `material-requests/print.blade.php` |
| **Distributions** | `distributions/{index, create, show}` | `distributions/print.blade.php` (Surat Jalan) |
| **Goods Receipts** | `goods-receipts/{index, create, edit, show}` | `goods-receipts/print.blade.php` |
| **Material Usages** | `material-usages/{index, create, show}` | `material-usages/print.blade.php` |
| **Daily Log** | `daily-log/index.blade.php` | `daily-log/print.blade.php` |
| **Tool Assignments** | `tool-assignments/{index, create, show}` | — |
| **Transit Losses** | `transit-losses/index.blade.php` | — |
| **Procurement (PR)** | `procurement/{index, create, show}` | — |
| **Purchase Orders** | `purchase-orders/{index, create, edit, show}` | `purchase-orders/{print, print-weekly, print-weekly-pdf}` + `WeeklyPurchaseOrderExport`, `PurchaseOrderItemTemplateExport` |
| **Purchase Receipts (Nota)** | `purchase-receipts/{index, create, show}` | `purchase-receipts/{print, print-report}`, `exports/purchase-receipts-weekly` + `WeeklyPurchaseReceiptExport` |
| **Project Notes** | `project-notes/{index, show, show-bulk, rental-show, transfer-show}` | `project-notes/{print, print-bulk, print-material, print-rentals}` + `BulkMaterialExport`, `SingleMaterialLedgerExport`, `WeeklyMaterialAndRentalExport` |
| **Payments & Kas** | `payments/{index, show, balance-requests}`, `balance-requests/{index, create, show}` | `payments/print-balance-request.blade.php`, `balance-requests/print.blade.php` |
| **Admin Sistem** | `users/{index, create, edit, show}`, `roles/index`, `warehouses/{index, create, edit}`, `projects/{index, create, edit}` | — |
| **Notifications** | `notifications/index.blade.php` | — |

---

## 3. Daftar Class Export Excel (`app/Exports/`)

Teridentifikasi **12 class Excel export/sheet**:
1. `BulkMaterialExport.php`
2. `MaterialGroupStockSheet.php`
3. `MaterialLedgerSheet.php`
4. `MaterialTypeGroupExport.php`
5. `MonthlyStockGroupExport.php`
6. `PurchaseOrderItemTemplateExport.php`
7. `SingleMaterialLedgerExport.php`
8. `ToolGroupStockSheet.php`
9. `ToolRentalSheet.php`
10. `WeeklyMaterialAndRentalExport.php`
11. `WeeklyPurchaseOrderExport.php`
12. `WeeklyPurchaseReceiptExport.php`

*(Catatan: Modul `suppliers` dan `units` terdapat di `routes/web.php`, namun belum ditemukan direktori view terpisah `resources/views/suppliers/` atau `resources/views/units/` — kemungkinan dikelola via modal atau controller redirect; hal ini dicatat sebagai catatan verifikasi di `09-technical-findings.md` dan `12-feature-traceability-matrix.md`.)*
