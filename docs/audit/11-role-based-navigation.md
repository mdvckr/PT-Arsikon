# 11 — Role-Based Navigation & Sidebar Visibility: PT Arsikon Cipta Karya

> **Status Audit:** Read-Only Source Code Investigation  
> **Sumber Verifikasi:** `resources/views/layouts/app.blade.php` (baris 1949–2265) dan `app/Http/Controllers/DashboardController.php`  

---

## 1. Mekanisme Penentuan Tampilan Sidebar

Di `resources/views/layouts/app.blade.php`, sidebar membaca peran pengguna aktif (`$authUser = auth()->user()`) dan gudang aktif (`$activeWarehouse = $authUser->activeWarehouse()`), lalu menghitung variabel visibilitas per grup menu:
- **Grup Global (Semua Role):** `Dashboard` (`route('dashboard')`).
- **Grup 1 — `TEKNIS`**
- **Grup 2 — `PENCATATAN NOTA HARIAN`** (khusus `Admin Pengadaan Proyek`) atau **`PENGADAAN`**
- **Grup 3 — `LOGISTIK`**
- **Grup 4 — `ADMIN SISTEM`**

---

## 2. Tabel Visibilitas Menu Sidebar per Role

| Grup & Menu Sidebar | Route | Owner | Admin Pusat | Adm. Log. Pusat | Adm. Log. Proyek | Site Eng. / Mgr / Proj. Mgr | Adm. Pengadaan | Adm. Pengadaan Proyek |
|---|---|---|---|---|---|---|---|---|
| **Dashboard** | `dashboard` | Tampil | Tampil | Tampil | Tampil | Tampil | Tampil | Tampil |
| **[TEKNIS] PO Lapangan** | `material-requests.index` | Tampil | Tampil | — | — | Tampil | *(di grup Pengadaan)* | — |
| **[TEKNIS] Log Harian Proyek** | `daily-log.index` | *(di grup Logistik)* | *(di grup Logistik)* | — | — | Tampil | — | — |
| **[NOTA HARIAN] Catat Nota Baru** | `purchase-receipts.create` | — | — | — | — | — | — | Tampil |
| **[NOTA HARIAN] Daftar Nota Harian** | `purchase-receipts.index` | — | — | — | — | — | — | Tampil |
| **[NOTA HARIAN] Buku Catatan Proyek** | `project-notes.index` | — | — | — | — | — | — | Tampil |
| **[NOTA HARIAN] Pengajuan Kas Proyek** | `project-balance-requests.index` | — | — | — | — | — | — | Tampil |
| **[PENGADAAN] Purchase Order (PO)** | `purchase-orders.index` | Tampil | Tampil | — | — | — | Tampil | — |
| **[PENGADAAN] PO Lapangan** | `material-requests.index` | — | — | — | — | *(di Teknis)* | Tampil | — |
| **[PENGADAAN] Nota Pembelian Harian** | `purchase-receipts.index` | Tampil | Tampil | — | — | — | Tampil | *(di Nota Harian)* |
| **[PENGADAAN] Buku Catatan Proyek** | `project-notes.index` | Tampil | Tampil | — | — | — | Tampil | *(di Nota Harian)* |
| **[PENGADAAN] Keuangan** | `payments.index` | Tampil | Tampil | — | — | — | Tampil | — |
| **[LOGISTIK] Surat Jalan** | `distributions.index` | Tampil | Tampil | Tampil | Tampil | — | — | — |
| **[LOGISTIK] Penerimaan Barang** | `goods-receipts.index` | — | Tampil | Tampil | Tampil | — | — | — |
| **[LOGISTIK] Inventori** | `inventory.index` | Tampil | Tampil | Tampil | Tampil | Tampil | — | — |
| **[LOGISTIK] Material** | `materials.index` | — | Tampil | Tampil | Tampil | Tampil | — | — |
| **[LOGISTIK] Alat** | `tools.index` | — | Tampil | Tampil | Tampil | Tampil | — | — |
| **[LOGISTIK] Pemakaian Material** | `material-usages.index` | — | Tampil | Tampil | Tampil | — | — | — |
| **[LOGISTIK] Peminjaman Alat** | `tool-assignments.index` | — | Tampil | Tampil | Tampil | — | — | — |
| **[LOGISTIK] Log Harian Proyek** | `daily-log.index` | Tampil | Tampil | — | — | *(di Teknis)* | — | — |
| **[ADMIN SISTEM] Pengguna & Akun** | `users.index` | — | Tampil | — | — | — | — | — |
| **[ADMIN SISTEM] Gudang & Proyek** | `warehouses.index` | — | Tampil | — | — | — | — | — |

---

## 3. Catatan Perilaku UI Sidebar (Terverifikasi dari `layouts/app.blade.php`)

1. **Mode Accordion vs Always-Open:**
   - Untuk role spesialis (`Site Engineer`/`Site Manager`/`Project Manager` pada `TEKNIS`, `Admin Pengadaan` pada `PENGADAAN`, `Admin Pengadaan Proyek` pada `PENCATATAN NOTA HARIAN`, serta `Admin Logistik Pusat`/`Admin Logistik Proyek` pada `LOGISTIK`), grup menu utama mereka tampil **terbuka permanen tanpa dropdown collapse**.
   - Untuk `Owner` dan `Admin Pusat`, setiap grup menggunakan Alpine.js accordion (`x-data="{ open: ... }"`) yang otomatis terbuka saat rute anak sedang aktif.
2. **Item Menu yang Tidak Memiliki Tautan Langsung di Sidebar (Akses Kontekstual/Sub-halaman):**
   - `procurements.*` (Procurement Request): Tidak muncul sebagai menu tingkat atas di sidebar (diakses melalui alur/sub-halaman terkait atau URL langsung).
   - `transit-losses.*`: Diakses melalui alur Penerimaan Barang / Distribusi, bukan menu sidebar terpisah.
   - `roles.*` & `projects.*`: Dikelompokkan di bawah pengelolaan Pengguna & Gudang/Proyek (`ADMIN SISTEM`), namun tab/halaman `roles` terpisah tidak memiliki link tersendiri di sidebar.
   - `suppliers.*`, `categories.*`, `units.*`: Diakses dari manajemen Master Data (Material/Alat/PO), bukan item sidebar tingkat atas.
3. **Catatan Teknis pada Kondisi Sidebar:**
   - Pada baris 2141–2143 `app.blade.php`, tautan `Buku Catatan Proyek` di dalam grup `PENGADAAN` muncul untuk siapa pun yang masuk blok `$canPengadaan` (tanpa `@can` khusus), sehingga `Owner`, `Admin Pusat`, dan `Admin Pengadaan` melihatnya.
   - Role `Owner` secara eksplisit dikecualikan dari `ADMIN SISTEM` (`!auth()->user()->hasRole('Owner') && auth()->user()->hasRole('Admin Pusat')`) dan dari sub-menu operasional `Penerimaan Barang`, `Material`, `Alat`, `Pemakaian Material`, `Peminjaman Alat` di grup `LOGISTIK`.
