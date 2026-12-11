# 02 — System Architecture: PT Arsikon Cipta Karya

> **Status Audit:** Read-Only Source Code Investigation  
> **Sumber Verifikasi:** `app/Http/Kernel.php`, `routes/*.php`, `app/Providers/*`, `config/*`, `resources/js/app.js`, `resources/views/layouts/app.blade.php`  

---

## 1. Pola Arsitektur Aplikasi

Aplikasi dibangun menggunakan arsitektur **Monolithic Modular Laravel MVC + Service Layer**:

```mermaid
flowchart TB
    Client["Browser / PWA Client (Tailwind + Alpine.js + Echo + SW)"]
    MW["HTTP Kernel & Middleware Stack\n(SecurityHeaders, DdosProtection, Auth, Verified, EnsureActiveWorkspace, EnsureNotReadOnlyOwner)"]
    Router["Routing Layer\n(routes/web.php, auth.php, api.php, channels.php)"]
    Ctrl["Controllers & FormRequests\n(Validasi input, Otorisasi Policy/Role, Delegasi)"]
    Svc["Service Layer (app/Services)\n(StockService, DistributionService, MaterialLedgerService, dll.)"]
    Model["Eloquent ORM Models & Policies\n(Relasi Multi-Gudang, Spatie Roles/Permissions)"]
    DB[("MySQL Database\n(7 Consolidated Migrations)")]
    QueueRT["Event / Broadcasting / Export\n(Laravel Reverb, WebPush, DomPDF, Maatwebsite Excel)"]

    Client --> MW --> Router --> Ctrl
    Ctrl --> Svc --> Model --> DB
    Ctrl --> Model
    Ctrl --> QueueRT
    Svc --> QueueRT
    QueueRT -.->|"WebSocket / WebPush"| Client
```

---

## 2. Pipeline Middleware (`app/Http/Kernel.php`)

### A. Global Middleware
Dijalankan pada seluruh request HTTP masuk:
1. `TrustProxies`
2. `SecurityHeaders` (header keamanan HTTP)
3. `DdosProtection` (pembatasan trafik anti-DDoS)
4. `HandleCors`
5. `PreventRequestsDuringMaintenance`
6. `ValidatePostSize`
7. `TrimStrings`
8. `ConvertEmptyStringsToNull`

### B. Web Middleware Group
Selain session, CSRF (`VerifyCsrfToken`), dan cookie encryption, grup `web` menyertakan:
- `EnsureNotReadOnlyOwner` — membatasi akun dengan role `Owner` agar bersifat *read-only* pada operasi tulis (perlu diverifikasi detail implementasinya di Fase 4).
- `EnsureActiveWorkspace` — memastikan pengguna memiliki konteks gudang aktif pada sesi (`active_warehouse_id`).

### C. Route Middleware Aliases
- `auth`, `auth.session`, `verified`, `throttle`, `signed`
- `workspace` (`EnsureActiveWorkspace`)
- `role`, `permission`, `role_or_permission` (`Spatie\Permission\Middleware\*`)
- `anti-ddos` (`DdosProtection`)
- `owner.readonly` (`EnsureNotReadOnlyOwner`)

---

## 3. Arsitektur Multi-Gudang (Workspace Isolation)

Berdasarkan `resources/views/layouts/app.blade.php` (baris 1950–2004) dan `routes/web.php`:
- Setiap pengguna (kecuali `Owner` yang dapat melihat seluruh gudang) terhubung ke satu atau beberapa `Warehouse` melalui relasi `$authUser->warehouses`.
- Pengguna dapat berpindah gudang aktif melalui `POST /workspace/switch` (`WorkspaceController@switch`) yang menyimpan pilihan di sesi (`session('active_warehouse_id')`).
- Gudang dibagi secara fungsional menjadi **Gudang Pusat** (sentral logistik) dan **Gudang Proyek** (terhubung ke `Project` melalui `$activeWarehouse->project`).

---

## 4. Arsitektur Keamanan & Berkas Privat

1. **Session & Cookie Policy (`.env.example`):** Mendukung `SESSION_SECURE_COOKIE=true`, `SESSION_SAME_SITE=strict`, dan middleware `auth.session` (mencegah sesi ganda/stale session).
2. **Rate Limiting (`routes/auth.php`):** Throttle khusus pada `register` (`throttle:5,1`), `login` (`throttle:login`), `forgot-password` (`throttle:forgot_password`), `reset-password` (`throttle:reset_password`), dan `verification.send` (`throttle:verification`).
3. **Private File Storage:** Berkas bukti/nota/lampiran tidak diakses langsung dari `public/`, melainkan dilayani melalui rute terproteksi `GET /secure-attachments/{path}` (`SecureAttachmentController@show`) di balik middleware `['auth', 'auth.session', 'verified']`.

---

## 5. Arsitektur Real-Time, Broadcast, dan PWA

Berdasarkan `routes/channels.php` dan `resources/js/app.js`:
- **Private Channels (Laravel Reverb):**
  - `App.Models.User.{id}` dan `user.{id}`: Notifikasi personal pengguna.
  - `admin-pusat`: Channel khusus role `Admin Pusat` untuk alur persetujuan & request.
  - `owner-monitoring`: Channel khusus role `Owner` untuk pemantauan eksekutif.
  - `warehouse.{warehouseId}`: Channel gudang spesifik (diizinkan untuk `Admin Pusat`, `Admin Logistik Pusat`, atau pengguna dengan `hasAccessToWarehouse`).
- **Progressive Web App (PWA) & WebPush:**
  - Endpoint `/manifest.json` dan `/sw.js` disediakan di `routes/web.php`.
  - Langganan push notification dikelola melalui `/push-subscriptions` (`PushSubscriptionController`).

---

## 6. Console Commands (`app/Console/Commands/`)

Teridentifikasi 4 perintah konsol kustom:
1. `CheckLateDeliverySchedules.php` — pengecekan jadwal pengiriman terlambat.
2. `CheckOverdueToolLoans.php` — pengecekan peminjaman alat yang melewati batas waktu.
3. `SecurityAuditCommand.php` — audit keamanan internal.
4. `SyncProcurementPermissions.php` — sinkronisasi permission pengadaan.

*(Catatan: Detail penjadwalan otomatis di `routes/console.php` belum dibaca pada fase ini dan akan dicatat di audit modul/temuan teknis).*
