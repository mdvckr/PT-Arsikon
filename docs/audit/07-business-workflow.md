# 07 — Business Workflows & Flowcharts: PT Arsikon Cipta Karya

> **Status Audit:** Read-Only Source Code Investigation  
> **Sumber Verifikasi:** `app/Services/*.php`, `app/Http/Controllers/*.php`, dan `database/migrations/*.php`  

Dokumen ini memetakan **11 alur bisnis utama** beserta diagram Mermaid yang diverifikasi langsung dari logika transaksi di source code.

---

## 1. Alur Autentikasi & Pemilihan Workspace Multi-Gudang

```mermaid
flowchart TD
    A["User Login (POST /login + throttle:login)"] --> B{"Kredensial Valid & User Aktif?"}
    B -- "Tidak" --> C["Gagal Login / Catat SecurityLog"]
    B -- "Ya" --> D["Middleware web: EnsureNotReadOnlyOwner & EnsureActiveWorkspace"]
    D --> E{"User Role = Owner?"}
    E -- "Ya" --> F["Akses Semua Gudang (Mode Read-Only)"]
    E -- "Tidak" --> G["Muat Gudang dari user_warehouses"]
    F --> H["Simpan active_warehouse_id ke Session"]
    G --> H
    H --> I["Dashboard Sesuai Role (DashboardMetricService)"]
    I --> J["User Bisa Ganti Gudang via POST /workspace/switch"]
```

---

## 2. Alur Permintaan Material Proyek (Material Request / PO Lapangan)

```mermaid
flowchart TD
    A["Site Engineer / Proyek buat MR (MaterialRequestService::createRequest)"] --> B["Status: draft / submitted"]
    B --> C{"Approval (Site Mgr / PM / Admin Pengadaan / Pusat)"}
    C -- "Reject" --> D["Status: rejected + rejection_reason"]
    C -- "Cancel" --> E["Status: cancelled"]
    C -- "Approve (approveRequest)" --> F["Status: approved (qty_approved tercatat)"]
    F --> G{"Jenis Fulfillment per Item?"}
    G -- "stock (Dari Gudang Pusat)" --> H["Buat Distribusi / Surat Jalan (DistributionService)"]
    G -- "purchase (Beli Baru)" --> I["Buat Procurement Request / PO Resmi"]
    H --> J["Update qty_fulfilled -> partially_fulfilled / fulfilled"]
    I --> J
```

---

## 3. Alur Pengadaan & Purchase Order Resmi (PR -> PO -> Schedules)

```mermaid
flowchart TD
    A["Procurement Request (PR): draft -> submitted"] --> B{"Approve PR (ProcurementController@approve)"}
    B -- "Reject" --> C["Status PR: rejected"]
    B -- "Approve" --> D["Status PR: approved"]
    D --> E["Buat Purchase Order (PurchaseOrderController@store)"]
    E --> F["Hitung week_number, iso_week & PoDeliverySchedule"]
    F --> G{"Approve PO (Anti Self-Approval)"}
    G -- "Cancel" --> H["Status PO: cancelled"]
    G -- "Approve" --> I["Status PO: approved -> Send (sent)"]
    I --> J["Goods Receipt Bertahap / Penuh"]
    J --> K["Update received_qty -> partial_received / received"]
    K --> L["Tutup PO jika selesai (close -> closed)"]
```

---

## 4. Alur Distribusi & Surat Jalan Antar-Gudang

```mermaid
flowchart TD
    A["Admin Logistik Pusat buat Distribusi (DistributionService::create)"] --> B["Status: draft"]
    B --> C["Kirim Barang (DistributionService::ship)"]
    C --> D["Potong Stok Gudang Asal (StockService::deductStock)"]
    D --> E["Tambah qty_in_transit & Status: in_transit"]
    E --> F["Cetak Surat Jalan (distributions.print)"]
    F --> G["Admin Gudang Tujuan Konfirmasi Terima (DistributionService::receive)"]
    G --> H{"Ada Selisih Rusak / Hilang?"}
    H -- "Tidak" --> I["Tambah Stok Gudang Tujuan (StockService::addStock)"]
    H -- "Ya" --> J["Catat qty_damaged_or_lost / qty_lost & TransitLoss"]
    J --> I
    I --> K["Status Distribusi: completed"]
```

---

## 5. Alur Penerimaan Barang (Goods Receipt)

```mermaid
flowchart TD
    A["Cek Jadwal Kedatangan (goods-receipts.scheduled-incoming)"] --> B["Buat Draft GR dari PO atau MR (GoodsReceiptService::create)"]
    B --> C["Status GR: draft (Unggah Invoice/Lampiran)"]
    C --> D["Konfirmasi GR (GoodsReceiptService::confirm)"]
    D --> E["Validasi Qty Diterima, Rusak, Hilang"]
    E --> F["StockService::addStock (Material) / ToolInventoryService::addStock (Alat)"]
    F --> G["Update received_qty pada PO & PoDeliverySchedule"]
    G --> H["GoodsReceiptService::updatePurchaseOrderStatus (partial_received / received)"]
    H --> I{"Ada qty_missing?"}
    I -- "Ya" --> J["Catat missing_status & Buat/Tautkan TransitLoss"]
    I -- "Tidak" --> K["GR Selesai Terkonfirmasi"]
```

---

## 6. Alur Klaim Kerugian Transit (Transit Loss)

```mermaid
flowchart TD
    A["Temuan Barang Rusak/Hilang saat GR atau Distribusi"] --> B["Catat Kerugian (TransitLossService::recordLoss)"]
    B --> C["Status: recorded (Simpan evidence_path & loss_value)"]
    C --> D{"Review & Approval (TransitLossController@approve/reject)"}
    D -- "Ajukan Klaim" --> E["Status: claim_filed"]
    E --> F{"Hasil Klaim?"}
    F -- "Diganti / Pulih" --> G["Status: recovered"]
    F -- "Dihapusbukukan" --> H["Status: written_off"]
```

---

## 7. Alur Pemakaian Material Lapangan & Log Harian Proyek

```mermaid
flowchart TD
    A["Admin Logistik Proyek Catat Pemakaian (MaterialUsageService::createUsage)"] --> B["Pilih Gudang Proyek, Penerima, Bagian Pekerjaan"]
    B --> C["StockService::deductStock + Catat StockMutation"]
    C --> D["Status: completed"]
    D --> E{"Perlu Pembatalan?"}
    E -- "Ya (cancelUsage)" --> F["Status: cancelled + StockService::addStock (Pemulihan)"]
    E -- "Tidak" --> G["Teragregasi ke DailyLogService::compile"]
    G --> H["Tampil & Cetak Log Harian Proyek (daily-log.index / print)"]
```

---

## 8. Alur Siklus Hidup & Peminjaman Alat (Tool Assignment & Maintenance)

```mermaid
flowchart TD
    A["Pengajuan Peminjaman Alat (ToolAssignmentController@store)"] --> B["Status: pending (Group di tool_loans / tool_assignments)"]
    B --> C{"Approval Peminjaman"}
    C -- "Reject / Cancel" --> D["Status: rejected / cancelled"]
    C -- "Approve" --> E["ToolInventoryService::borrow -> Status: active"]
    E --> F{"Melewati expected_return_at?"}
    F -- "Ya (CheckOverdueToolLoans)" --> G["Status: overdue + Notifikasi"]
    F -- "Pengembalian (return)" --> H["Inspeksi Kondisi: good / damaged / lost (ToolInspection)"]
    H --> I["ToolInventoryService::returnStockDetailed -> Status: returned"]
    I --> J{"Ada Alat Rusak?"}
    J -- "Ya" --> K["moveToMaintenance -> Tabel maintenances"]
    J -- "Tidak" --> L["Kembali ke stock_available"]
```

---

## 9. Alur Nota Pembelian Harian (Purchase Receipts)

```mermaid
flowchart TD
    A["Admin Pengadaan Proyek Catat Nota Baru (PurchaseReceiptController@store)"] --> B["Unggah Foto Bukti Nota + Rincian Item, Diskon, Ongkir"]
    B --> C["Hitung total_amount & Cek Saldo Kas Proyek (project.operational_balance)"]
    C --> D{"Saldo Kas Cukup?"}
    D -- "Ya (payment_source = project_cash)" --> E["Potong operational_balance & Catat ProjectBalanceLog"]
    D -- "Kurang / Menunggu" --> F["Catat balance_shortage & Status: waiting_balance / unpaid"]
    F --> G["Setelah Top-Up: processWaitingBalance"]
    E --> H["Laporan Mingguan/Bulanan PDF & Export Excel"]
    G --> H
```

---

## 10. Alur Buku Catatan Proyek (Project Material Notes)

```mermaid
flowchart TD
    A["Pilih Sub-Buku di /project-notes (ProjectMaterialNoteController)"] --> B1["1. Buku Catatan Material / Cor (MaterialLedgerService)"]
    A --> B2["2. Sewa Alat Proyek Mingguan (ProjectToolRental + Logs)"]
    A --> B3["3. Surat Jalan Mobilisasi Antar-Proyek (ProjectMaterialTransfer)"]
    A --> B4["4. Catatan Material Curah / Ritase (ProjectBulkMaterial)"]
    B1 --> C["Hitung Deposit, Pengiriman & Sisa Volume Otomatis"]
    B2 --> D["Catat Durasi Jam/Rit/Shift Harian"]
    B3 --> E["Catat Mobilisasi Alat/Material Antar Site"]
    B4 --> F["Catat Ritase Pasir/Batu & Subtotal"]
    C --> G["Cetak PDF & Export Excel Rekap Proyek"]
    D --> G
    E --> G
    F --> G
```

---

## 11. Alur Keuangan, Pembayaran PO & Pengajuan Kas Lapangan

```mermaid
flowchart TD
    subgraph "A. Pengajuan Kas Lapangan (ProjectBalanceRequest)"
        A1["Admin Pengadaan Proyek Ajukan Kas (project-balance-requests.store)"] --> A2["Status: pending (Rincian Item & Tanda Tangan)"]
        A2 --> A3{"Approval Admin Pengadaan Pusat"}
        A3 -- "Reject" --> A4["Status: rejected + rejection_reason"]
        A3 -- "Approve" --> A5["Unggah Bukti Transfer (SecureAttachment)"]
        A5 --> A6["Tambah operational_balance Proyek + Catat ProjectBalanceLog"]
    end

    subgraph "B. Pembayaran PO & Top-Up (PaymentController)"
        B1["Buat Pembayaran PO / Termin (payments.store) atau Top-Up Saldo"] --> B2["Status: pending"]
        B2 --> B3{"Verifikasi Keuangan (payments.verify / reject)"}
        B3 -- "Verify" --> B4["Status: verified + Update paid_amount PO / Saldo Proyek"]
        B3 -- "Reject" --> B5["Status: rejected"]
    end
```
