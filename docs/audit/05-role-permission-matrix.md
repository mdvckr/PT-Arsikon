# 05 — Role & Permission Matrix: PT Arsikon Cipta Karya

> **Status Audit:** Read-Only Source Code Investigation  
> **Sumber Verifikasi:** `app/Support/RolePermissionDefinitions.php`, `app/Http/Middleware/EnsureNotReadOnlyOwner.php`, `app/Policies/*.php`, dan pengecekan otorisasi pada `app/Http/Controllers/*.php`  

---

## 1. Daftar 9 Role Kanonikal

Berdasarkan `app/Support/RolePermissionDefinitions.php`, sistem mendefinisikan **9 role kanonikal** (plus peta alias legacy `ALIAS_MAP` untuk kompatibilitas penamaan lama):

| No | Role Kanonikal | Sifat Akses | Cakupan Gudang | Alias Legacy (dalam `ALIAS_MAP`) |
|---|---|---|---|---|
| 1 | `Owner` | **View-Only Eksekutif** (seluruh permission `view %`, namun mutasi diblokir oleh `EnsureNotReadOnlyOwner`) | Multi-Gudang (Semua Gudang) | — |
| 2 | `Admin Pusat` | **Full Access** (seluruh permission) | Kantor Pusat & Semua Gudang | `Admin`, `admin_pusat` |
| 3 | `Admin Logistik Pusat` | Operasional Logistik Sentral (Master Data, GR, Distribusi, Pemakaian, Alat, Inventori, Transit Loss) | Gudang Pusat (dan monitoring distribusi) | `Admin Logistik Pusat` |
| 4 | `Admin Logistik Proyek` | Operasional Logistik Lapangan (Distribusi, GR, Pemakaian, Alat, Inventori, Master Data terbatas, Transit Loss) | Gudang Proyek yang ditugaskan | `Admin Logistik Proyek` |
| 5 | `Site Engineer` | Teknis Lapangan (Log Harian, PO Lapangan/Material Request, Lihat Inventori/Master) | Gudang Proyek yang ditugaskan | `User`, `Admin Proyek`, `Karyawan`, `karyawan` |
| 6 | `Site Manager` | Teknis Lapangan + Approval MR & GR | Gudang Proyek yang ditugaskan | — |
| 7 | `Project Manager` | Teknis Lapangan + Approval MR & GR | Gudang Proyek yang ditugaskan | — |
| 8 | `Admin Pengadaan` | Pengadaan Pusat (PR, PO Resmi, Approval MR, Nota Harian, Keuangan/Payments, Approval Kas Proyek) | Kantor Pusat / Lintas Proyek | `Admin Pengadaan`, `admin_po` |
| 9 | `Admin Pengadaan Proyek` | Pengadaan Lapangan (Nota Harian CRUD, Pengajuan Kas Proyek, Lihat Material/Supplier) | Proyek yang ditugaskan | `admin-po-nota`, `po_nota_harian`, `po_lapangan`, `admin_po_proyek` |

---

## 2. Middleware Penjaga (Guardrails)

1. **`EnsureNotReadOnlyOwner` (`app/Http/Middleware/EnsureNotReadOnlyOwner.php`):**
   - Jika user memiliki role `Owner` dan method HTTP bukan `GET`, `HEAD`, atau `OPTIONS`, middleware otomatis memblokir dengan HTTP `403` kecuali untuk rute:
     - `workspace.switch`
     - `notifications.markAllAsRead`
     - `notifications.markAsRead`
     - `profile.*`
     - `logout`
2. **`EnsureActiveWorkspace` (`app/Http/Middleware/EnsureActiveWorkspace.php`):**
   - Menentukan `$activeWarehouse = $user->activeWarehouse()`, menyimpannya ke `session('active_warehouse_id')`, dan membagikannya ke seluruh Blade view (`view()->share('activeWarehouse', $activeWarehouse)`).
3. **Route Middleware pada PO (`routes/web.php`):**
   - Seluruh rute `/purchase-orders/*` dibatasi oleh middleware `role:Owner|Super Admin|Admin Pusat|Admin|Admin Pengadaan|Admin Pengadaan Proyek|admin_pusat`.
   - Di dalam `PurchaseOrderController` dan `PurchaseOrderPolicy`, role `Admin Pengadaan Proyek` secara eksplisit ditolak (`abort(403)` / `return false`) untuk operasi PO Resmi agar terisolasi hanya pada Nota Pembelian Harian & Pengajuan Kas.

---

## 3. Matriks Permission per Modul (dari `RolePermissionDefinitions::ROLE_PERMISSIONS`)

| Modul / Domain | Permission | Owner | Admin Pusat | Adm. Log. Pusat | Adm. Log. Proyek | Site Eng. | Site Mgr | Proj. Mgr | Adm. Pengadaan | Adm. Pengadaan Proyek |
|---|---|---|---|---|---|---|---|---|---|---|
| **Users & Roles** | `view/create/edit/delete users` | View* | Full | — | — | — | — | — | — | — |
| **Projects & Warehouses** | `projects.manage` | View* | Full | — | — | Yes | Yes | Yes | — | — |
| | `warehouses.manage` | View* | Full | — | — | — | — | — | — | — |
| **Master: Suppliers** | `view / create / edit / delete` | View* | Full | V, C, E | V, C | — | — | — | V, C, E | V |
| **Master: Materials** | `view / create / edit / delete` | View* | Full | V, C, E, D | V, C, E | V | V | V | V | V |
| **Master: Tools** | `view / create / edit / delete` | View* | Full | V, C, E, D | V, C, E | V | V | V | V | — |
| **Master: Categories** | `view / create / edit / delete` | View* | Full | V, C, E, D | V, C | V | V | V | — | — |
| **Inventory** | `view inventory` / `delete` | V | V, D | V | V | V | V | V | V | — |
| **Material Requests** | `view` / `create` / `approve` | V | V, C, A | — | — | V, C | V, C, A | V, C, A | V, A | — |
| **Distributions** | `view` / `create` / `ship` / `receive` | V | Full | Full | Full | — | — | — | — | — |
| **Goods Receipts** | `view` / `create` / `confirm` | V | Full | Full | Full | — | V, C | V, C | — | — |
| **Material Usages** | `view` / `create` / `cancel` | V | Full | Full | Full | — | — | — | — | — |
| **Tool Assignments** | `view` / `create` / `approve` / `return` / `inspect` / `cancel` | V | Full | Full | Full | — | — | — | — | — |
| **Transit Losses** | `create` / `approve` | — | C, A | C | C | — | — | — | — | — |
| **Daily Logs** | `view daily logs` | V | V | — | — | V | V | V | — | — |
| **Procurement (PR)** | `view` / `create` / `approve` | V | V, C, A | — | — | — | — | — | V, C | — |
| **Purchase Orders** | `view` / `create` / `edit` / `approve` / `send` / `cancel` / `close` | V | Full | — | — | — | — | — | V, C, E, A, S, Can | — (Diblokir di Policy & Controller) |
| **Purchase Receipts (Nota)** | `view` / `create` / `delete` | V | Full | — | — | — | — | — | V, C, D | V, C, D |
| **Payments (Keuangan)** | `view` / `create` / `verify` | V | Full | — | — | — | — | — | V, C | — |
| **Balance Requests (Kas)** | `view` / `create` / `approve` / `reject` | V | Full | — | — | — | — | — | V, A, R | V, C |
| **Reports & Audit** | `view reports` / `view audit logs` | V | Full | — | — | — | — | — | — | — |

*\*Catatan: Role `Owner` mendapatkan semua permission berawalan `view ` secara dinamis di seeder (`RoleAndPermissionSeeder`), dan dibatasi murni read-only oleh `EnsureNotReadOnlyOwner`.*

---

## 4. Kebijakan Otorisasi Khusus (Policies)

1. **`MaterialUsagePolicy`**: Mengizinkan `Admin Logistik Proyek` melakukan *bypass approval* dan membuat `MaterialUsage` tanpa `MaterialRequest` hanya pada gudang proyek (`!$warehouse->isCentral()`) yang berada dalam aksesnya (`hasAccessToWarehouse`).
2. **`PurchaseOrderPolicy`**: Mengatur `viewAny`, `view`, `create`, `update`, `delete`, `approve` serta secara eksplisit menolak `Admin Pengadaan Proyek`.
3. **`PurchaseReceiptPolicy`**: Mengizinkan `viewAny`/`view` bagi user terautentikasi, dan membatasi `create`/`update`/`delete` ke peran Pengadaan/Admin Pusat/Admin Pengadaan Proyek.
4. **`RolePolicy`**: Hanya `Owner` dan `Admin Pusat` yang dapat mengelola role; melarang penghapusan `RoleController::PROTECTED_ROLES` maupun role yang masih memiliki pengguna.
