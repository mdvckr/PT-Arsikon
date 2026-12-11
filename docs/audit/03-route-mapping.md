# 03 — Route Mapping: PT Arsikon Cipta Karya

> **Status Audit:** Read-Only Source Code Investigation  
> **Sumber Verifikasi:** `routes/web.php`, `routes/auth.php`, `routes/api.php`, `routes/channels.php`  

---

## 1. Rute Publik & Autentikasi (`routes/web.php` & `routes/auth.php`)

| Method | URI | Controller / Action | Middleware | Nama Route |
|---|---|---|---|---|
| GET | `/` | Redirect ke `dashboard` atau `login` | `web` | — |
| GET/POST | `/register` | `RegisteredUserController` | `guest` (+ `throttle:5,1` POST) | `register` |
| GET/POST | `/login` | `AuthenticatedSessionController` | `guest` (+ `throttle:login` POST) | `login` |
| GET/POST | `/forgot-password` | `PasswordResetLinkController` | `guest` (+ `throttle:forgot_password` POST) | `password.request`, `password.email` |
| GET/POST | `/reset-password/{token}`, `/reset-password` | `NewPasswordController` | `guest` (+ `throttle:reset_password` POST) | `password.reset`, `password.store` |
| GET | `/verify-email`, `/verify-email/{id}/{hash}` | `EmailVerificationPromptController`, `VerifyEmailController` | `auth` (+ `signed,throttle:6,1`) | `verification.notice`, `verification.verify` |
| POST | `/email/verification-notification` | `EmailVerificationNotificationController@store` | `auth`, `throttle:verification` | `verification.send` |
| GET/POST | `/confirm-password` | `ConfirmablePasswordController` | `auth` | `password.confirm` |
| PUT | `/password` | `PasswordController@update` | `auth` | `password.update` |
| POST | `/logout` | `AuthenticatedSessionController@destroy` | `auth` | `logout` |
| GET | `/manifest.json` | Closure (PWA Manifest JSON) | `web` | `manifest.json` |
| GET | `/sw.js` | Closure (Service Worker JS) | `web` | `sw.js` |

---

## 2. Rute Aplikasi Terproteksi (`middleware(['auth', 'auth.session', 'verified'])`)

### A. Dashboard, Workspace, Profil & Notifikasi
| Method | URI | Controller / Action | Nama Route |
|---|---|---|---|
| GET | `/dashboard` | `DashboardController@index` | `dashboard` |
| POST | `/workspace/switch` | `WorkspaceController@switch` | `workspace.switch` |
| GET / PATCH / DELETE | `/profile` | `ProfileController@edit, update, destroy` | `profile.edit, update, destroy` |
| DELETE | `/profile/photo` | `ProfileController@destroyPhoto` | `profile.photo.destroy` |
| GET | `/notifications/latest` | `NotificationController@latest` | `notifications.latest` |
| POST | `/notifications/{id}/read` | `NotificationController@markAsRead` | `notifications.read` |
| POST | `/notifications/mark-all-read` | `NotificationController@markAllRead` | `notifications.markAllRead` |
| POST / DELETE | `/push-subscriptions` | `PushSubscriptionController@store, destroy` | `push.subscribe, push.unsubscribe` |
| GET | `/secure-attachments/{path}` | `SecureAttachmentController@show` (`where('path', '.*')`) | `secure-attachments.show` |

### B. Master Data
| Method | URI | Controller / Action | Nama Route |
|---|---|---|---|
| RESOURCE | `/materials` | `MaterialController` | `materials.*` |
| RESOURCE | `/tools` | `ToolController` | `tools.*` |
| RESOURCE | `/suppliers` | `SupplierController` | `suppliers.*` |
| RESOURCE | `/categories` | `CategoryController` | `categories.*` |
| RESOURCE | `/units` | `UnitController` | `units.*` |

### C. Logistik, Penerimaan Barang, Distribusi & Inventaris
| Method | URI | Controller / Action | Nama Route |
|---|---|---|---|
| GET | `/goods-receipts/scheduled-incoming` | `GoodsReceiptController@scheduledIncoming` | `goods-receipts.scheduled-incoming` |
| GET | `/goods-receipts/po-items/{purchaseOrder}` | `GoodsReceiptController@getPoItems` | `goods-receipts.po-items` |
| GET | `/goods-receipts/mr-items/{materialRequest}` | `GoodsReceiptController@getMrItems` | `goods-receipts.mr-items` |
| RESOURCE | `/goods-receipts` (`except: edit, update`) | `GoodsReceiptController` | `goods-receipts.*` |
| POST | `/goods-receipts/{goodsReceipt}/confirm` | `GoodsReceiptController@confirm` | `goods-receipts.confirm` |
| GET | `/goods-receipts/{goodsReceipt}/print` | `GoodsReceiptController@print` | `goods-receipts.print` |
| GET / POST | `/transit-losses`, `/transit-losses/{transitLoss}/approve`, `reject` | `TransitLossController` | `transit-losses.*` |
| GET | `/material-requests/stock/{material}` | `MaterialRequestController@checkStock` | `material-requests.stock` |
| RESOURCE | `/material-requests` | `MaterialRequestController` | `material-requests.*` |
| POST | `/material-requests/{materialRequest}/approve`, `reject` | `MaterialRequestController@approve, reject` | `material-requests.approve, reject` |
| RESOURCE | `/distributions` (`except: edit, update`) | `DistributionController` | `distributions.*` |
| GET | `/distributions/{distribution}/print` | `DistributionController@print` | `distributions.print` |
| POST | `/distributions/{distribution}/ship`, `receive` | `DistributionController@ship, receive` | `distributions.ship, receive` |
| GET | `/material-usages/details/{material}` | `MaterialUsageController@getMaterialDetails` | `material-usages.details` |
| RESOURCE | `/material-usages` (`except: edit, update`) | `MaterialUsageController` | `material-usages.*` |
| GET | `/material-usages/{materialUsage}/print` | `MaterialUsageController@print` | `material-usages.print` |
| POST | `/material-usages/{materialUsage}/cancel` | `MaterialUsageController@cancel` | `material-usages.cancel` |
| GET / POST / GET | `/daily-log`, `/daily-log/{dailyLog}/print` | `DailyLogController@index, store, show, print` | `daily-log.*` |
| RESOURCE | `/tool-assignments` (`except: edit, update`) | `ToolAssignmentController` | `tool-assignments.*` |
| POST | `/tool-assignments/{toolAssignment}/approve, reject, return, cancel` | `ToolAssignmentController` | `tool-assignments.approve, reject, return, cancel` |
| GET / POST | `/inventory`, `/inventory/adjust` | `InventoryController@index, adjust` | `inventory.index, adjust` |

### D. Pengadaan, PO Resmi, Nota Harian, Buku Catatan Proyek & Keuangan
| Method | URI | Controller / Action | Middleware Tambahan | Nama Route |
|---|---|---|---|---|
| RESOURCE + approve/reject | `/procurements`, `/procurements/{procurement}/approve, reject` | `ProcurementController` | `auth, auth.session, verified` | `procurements.*` |
| GET / POST / RESOURCE | `/purchase-orders` (template, import, weekly-report, print, file, approve, send, cancel, close, schedules) | `PurchaseOrderController` | `role:Owner\|Super Admin\|Admin Pusat\|Admin\|Admin Pengadaan\|Admin Pengadaan Proyek\|admin_pusat` | `purchase-orders.*` |
| GET / POST / RESOURCE | `/purchase-receipts` (reports, update-status, process-balance, print, print-weekly, print-monthly, export-weekly, file) | `PurchaseReceiptController` | `auth, auth.session, verified` | `purchase-receipts.*` |
| GET / POST / DELETE | `/project-notes` (ledgers, entries, rentals, rental-logs, transfers, transfer-items, bulk-materials, bulk-items, export, print) | `ProjectMaterialNoteController` | `auth, auth.session, verified` | `project-notes.*` |
| GET / POST | `/payments` (topup-balance, request-balance, balance-requests/approve, reject, verify, reject) | `PaymentController` | `auth, auth.session, verified` | `payments.*` |
| GET / POST | `/project-balance-requests` (index, create, store, show, print, proof, approve, reject) | `ProjectBalanceRequestController` | `auth, auth.session, verified` | `project-balance-requests.*` |

### E. Administrasi Sistem
| Method | URI | Controller / Action | Nama Route |
|---|---|---|---|
| RESOURCE | `/users` | `UserController` | `users.*` |
| RESOURCE | `/roles` | `RoleController` | `roles.*` |
| RESOURCE | `/warehouses` | `WarehouseController` | `warehouses.*` |
| RESOURCE | `/projects` | `ProjectController` | `projects.*` |

---

## 3. Rute API & Broadcast (`routes/api.php`, `routes/channels.php`)

- **API (`routes/api.php`):** Hanya memiliki 1 endpoint: `GET /api/user` (`middleware('auth:sanctum')`).
- **Broadcast Channels (`routes/channels.php`):**
  - `App.Models.User.{id}` & `user.{id}` (user matching)
  - `admin-pusat` (role `Admin Pusat`)
  - `owner-monitoring` (role `Owner`)
  - `warehouse.{warehouseId}` (`Admin Pusat`, `Admin Logistik Pusat`, atau user dengan akses gudang terkait)
