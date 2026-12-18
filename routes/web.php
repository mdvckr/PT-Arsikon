<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MaterialController;
use App\Http\Controllers\ToolController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\GoodsReceiptController;
use App\Http\Controllers\MaterialRequestController;
use App\Http\Controllers\DistributionController;
use App\Http\Controllers\ToolAssignmentController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\WarehouseController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\WorkspaceController;
use App\Http\Controllers\ProcurementController;
use App\Http\Controllers\PurchaseOrderController;
use App\Http\Controllers\PurchaseReceiptController;
use App\Http\Controllers\ProjectMaterialNoteController;
use App\Http\Controllers\ProjectBalanceRequestController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\MaterialUsageController;
use App\Http\Controllers\DailyLogController;
use App\Http\Controllers\PushSubscriptionController;
use App\Http\Controllers\TransitLossController;
use App\Http\Controllers\SecureAttachmentController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

Route::get('/', fn() => redirect()->route('login'));

Route::middleware(['auth', 'auth.session', 'verified'])->group(function () {

    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Workspace
    Route::post('/workspace/switch', [WorkspaceController::class, 'switch'])->name('workspace.switch');

    // Profile
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/profile/photo', [ProfileController::class, 'updatePhoto'])->name('profile.photo.update');
    Route::delete('/profile/photo', [ProfileController::class, 'deletePhoto'])->name('profile.photo.delete');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Notifications
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/unread-count', [NotificationController::class, 'unreadCount'])->name('notifications.unreadCount');
    Route::get('/notifications/unread', [NotificationController::class, 'unreadList'])->name('notifications.unread');
    Route::post('/notifications/mark-all-as-read', [NotificationController::class, 'markAllAsRead'])->name('notifications.markAllAsRead');
    Route::post('/notifications/{id}/mark-as-read', [NotificationController::class, 'markAsRead'])->name('notifications.markAsRead');
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');

    // Web Push Subscriptions
    Route::post('/push-subscriptions', [PushSubscriptionController::class, 'store'])->name('push-subscriptions.store');
    Route::delete('/push-subscriptions', [PushSubscriptionController::class, 'destroy'])->name('push-subscriptions.destroy');

    // Master Data
    Route::get('/materials/export-group', [MaterialController::class, 'exportGroup'])->name('materials.export-group');
    Route::get('/materials/export-monthly', [MaterialController::class, 'exportMonthly'])->name('materials.export-monthly');
    Route::post('/materials/delete-group', [MaterialController::class, 'deleteGroup'])->name('materials.delete-group');
    Route::resource('materials', MaterialController::class);
    Route::post('/tools/delete-group', [ToolController::class, 'deleteGroup'])->name('tools.delete-group');
    Route::post('/tools/{tool}/add-stock', [ToolController::class, 'addStock'])->name('tools.addStock');
    Route::resource('tools', ToolController::class);
    Route::resource('suppliers', SupplierController::class);

    // Categories & Units (combined page)
    Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
    Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');
    Route::put('/categories/{category}', [CategoryController::class, 'updateCategory'])->name('categories.update');
    Route::delete('/categories/{category}', [CategoryController::class, 'destroyCategory'])->name('categories.destroy');
    Route::post('/units', [CategoryController::class, 'storeUnit'])->name('units.store');
    Route::put('/units/{unit}', [CategoryController::class, 'updateUnit'])->name('units.update');
    Route::delete('/units/{unit}', [CategoryController::class, 'destroyUnit'])->name('units.destroy');


    // Goods Receipts
    Route::get('/goods-receipts/scheduled-incoming', [GoodsReceiptController::class, 'getScheduledIncoming'])->name('goods-receipts.scheduledIncoming');
    Route::get('/goods-receipts/po-items/{purchaseOrder}', [GoodsReceiptController::class, 'getPoItems'])->name('goods-receipts.poItems');
    Route::get('/goods-receipts/mr-items/{materialRequest}', [GoodsReceiptController::class, 'getMrItems'])->name('goods-receipts.mrItems');
    Route::get('/goods-receipts/receipt-items/{purchaseReceipt}', [GoodsReceiptController::class, 'getPurchaseReceiptItems'])->name('goods-receipts.receiptItems');
    Route::post('/goods-receipts/{goodsReceipt}/confirm', [GoodsReceiptController::class, 'confirm'])->name('goods-receipts.confirm');
    Route::get('/goods-receipts/{goodsReceipt}/print', [GoodsReceiptController::class, 'print'])->name('goods-receipts.print');
    Route::resource('goods-receipts', GoodsReceiptController::class)->only(['index', 'create', 'store', 'show', 'edit', 'update', 'destroy']);

    // Transit Losses (Kehilangan Barang di Perjalanan)
    Route::get('/transit-losses', [TransitLossController::class, 'index'])->name('transit-losses.index');
    Route::post('/transit-losses', [TransitLossController::class, 'store'])->name('transit-losses.store');
    Route::post('/transit-losses/{transitLoss}/approve', [TransitLossController::class, 'approve'])->name('transit-losses.approve');
    Route::post('/transit-losses/{transitLoss}/status', [TransitLossController::class, 'updateStatus'])->name('transit-losses.status');

    // Material Requests
    Route::get('/material-requests/report/weekly', [MaterialRequestController::class, 'weeklyReport'])->name('material-requests.weekly-report');
    Route::get('/material-requests/export-weekly-excel', [MaterialRequestController::class, 'exportWeeklyExcel'])->name('material-requests.export-weekly-excel');
    Route::get('/material-requests/stock', [MaterialRequestController::class, 'getStock'])->name('material-requests.stock');
    Route::post('/material-requests/{materialRequest}/approve', [MaterialRequestController::class, 'approve'])->name('material-requests.approve');
    Route::post('/material-requests/{materialRequest}/reject', [MaterialRequestController::class, 'reject'])->name('material-requests.reject');
    Route::resource('material-requests', MaterialRequestController::class)->only(['index', 'create', 'store', 'show', 'edit', 'update']);

    // Distributions
    Route::get('/distributions/{distribution}/print', [DistributionController::class, 'print'])->name('distributions.print');
    Route::match(['get', 'post'], '/distributions/{distribution}/ship', [DistributionController::class, 'ship'])->name('distributions.ship');
    Route::post('/distributions/{distribution}/receive', [DistributionController::class, 'receive'])->name('distributions.receive');
    Route::resource('distributions', DistributionController::class)->only(['index', 'create', 'store', 'show']);

    // Material Usages (Pemakaian Material Proyek / Lapangan)
    Route::get('/material-requests/{materialRequest}/details', [MaterialUsageController::class, 'getMRDetails'])->name('material-requests.details');
    Route::get('/material-usages/export-weekly', [MaterialUsageController::class, 'exportWeekly'])->name('material-usages.export-weekly');
    Route::resource('material-usages', MaterialUsageController::class)->only(['index', 'create', 'store', 'show']);
    Route::get('/material-usages/{materialUsage}/print', [MaterialUsageController::class, 'print'])->name('material-usages.print');
    Route::post('/material-usages/{materialUsage}/cancel', [MaterialUsageController::class, 'cancel'])->name('material-usages.cancel');

    // Daily Site Activity & Material Log (Laporan / Log Harian Proyek)
    Route::get('/daily-log', [DailyLogController::class, 'index'])->name('daily-log.index');
    Route::get('/daily-log/print', [DailyLogController::class, 'print'])->name('daily-log.print');

    // Tool Assignments / Loans
    Route::resource('tool-assignments', ToolAssignmentController::class)->only(['index', 'create', 'store', 'show']);
    Route::post('/tool-assignments/{toolLoan}/approve', [ToolAssignmentController::class, 'approve'])->name('tool-assignments.approve');
    Route::post('/tool-assignments/{toolLoan}/reject', [ToolAssignmentController::class, 'reject'])->name('tool-assignments.reject');
    Route::post('/tool-assignments/{toolLoan}/return', [ToolAssignmentController::class, 'return'])->name('tool-assignments.return');
    Route::post('/tool-assignments/{toolLoan}/cancel', [ToolAssignmentController::class, 'cancel'])->name('tool-assignments.cancel');

    // Inventory
    Route::get('/inventory', [InventoryController::class, 'index'])->name('inventory.index');

    // Procurement Requests
    Route::resource('procurement', ProcurementController::class)->only(['index','create','store','show']);
    Route::post('/procurement/{procurement}/approve', [ProcurementController::class, 'approve'])->name('procurement.approve');
    Route::post('/procurement/{procurement}/reject',  [ProcurementController::class, 'reject'])->name('procurement.reject');

    // Purchase Orders (Hanya Admin Pusat, Admin Pengadaan, Admin Pengadaan, Owner, Super Admin, Admin Pengadaan Proyek, admin_pusat)
    Route::group(['middleware' => ['role:Owner|Super Admin|Admin Pusat|Admin|Admin Pengadaan|Admin Pengadaan|Admin Pengadaan Proyek|admin_pusat']], function () {
        Route::get('/purchase-orders/report/weekly',            [PurchaseOrderController::class, 'weeklyReport'])->name('purchase-orders.weekly-report');
        Route::get('/purchase-orders/export-weekly-excel',      [PurchaseOrderController::class, 'exportWeeklyExcel'])->name('purchase-orders.export-weekly-excel');
        Route::get('/purchase-orders/template-items-excel',     [PurchaseOrderController::class, 'downloadItemsTemplate'])->name('purchase-orders.template-items-excel');
        Route::post('/purchase-orders/import-items-excel',       [PurchaseOrderController::class, 'importItemsExcel'])->name('purchase-orders.import-items-excel');
        Route::resource('purchase-orders', PurchaseOrderController::class)->only(['index','create','store','show','edit','update']);
        Route::get('/purchase-orders/{purchaseOrder}/print',   [PurchaseOrderController::class, 'print'])->name('purchase-orders.print');
        Route::get('/purchase-orders/{purchaseOrder}/file',    [PurchaseOrderController::class, 'file'])->name('purchase-orders.file');
        Route::post('/purchase-orders/{purchaseOrder}/approve', [PurchaseOrderController::class, 'approve'])->name('purchase-orders.approve');
        Route::post('/purchase-orders/{purchaseOrder}/send',   [PurchaseOrderController::class, 'send'])->name('purchase-orders.send');
        Route::post('/purchase-orders/{purchaseOrder}/cancel', [PurchaseOrderController::class, 'cancel'])->name('purchase-orders.cancel');
        Route::post('/purchase-orders/{purchaseOrder}/close',  [PurchaseOrderController::class, 'close'])->name('purchase-orders.close');
        Route::post('/purchase-orders/{purchaseOrder}/settle-payment', [PurchaseOrderController::class, 'settlePayment'])->name('purchase-orders.settle-payment');
        Route::put('/purchase-orders/{purchaseOrder}/schedules', [PurchaseOrderController::class, 'updateSchedules'])->name('purchase-orders.update-schedules');
    });

    // Nota Pembelian Harian / Purchase Receipts
    Route::get('/purchase-receipts/report/weekly',   [PurchaseReceiptController::class, 'weeklyReport'])->name('purchase-receipts.weekly-report');
    Route::get('/purchase-receipts/report/monthly',  [PurchaseReceiptController::class, 'monthlyReport'])->name('purchase-receipts.monthly-report');
    Route::patch('/purchase-receipts/{purchaseReceipt}/update-status', [PurchaseReceiptController::class, 'updateStatus'])->name('purchase-receipts.update-status');
    Route::post('/purchase-receipts/{purchaseReceipt}/process-balance', [PurchaseReceiptController::class, 'processWaitingBalance'])->name('purchase-receipts.process-balance');
    Route::post('/purchase-receipts/{purchaseReceipt}/settle-piutang', [PurchaseReceiptController::class, 'settlePiutang'])->name('purchase-receipts.settle-piutang');
    Route::get('/purchase-receipts/{purchaseReceipt}/print',         [PurchaseReceiptController::class, 'print'])->name('purchase-receipts.print');
    Route::get('/purchase-receipts/{purchaseReceipt}/print-weekly',  [PurchaseReceiptController::class, 'printWeekly'])->name('purchase-receipts.print-weekly');
    Route::get('/purchase-receipts/{purchaseReceipt}/print-monthly', [PurchaseReceiptController::class, 'printMonthly'])->name('purchase-receipts.print-monthly');
    Route::get('/purchase-receipts/export-weekly',  [PurchaseReceiptController::class, 'exportWeekly'])->name('purchase-receipts.export-weekly');
    Route::get('/purchase-receipts/{purchaseReceipt}/file',          [PurchaseReceiptController::class, 'file'])->name('purchase-receipts.file');
    Route::resource('purchase-receipts', PurchaseReceiptController::class);

    // Catatan Material & Sewa Alat Proyek (Mingguan)
    Route::get('/project-notes', [ProjectMaterialNoteController::class, 'index'])->name('project-notes.index');
    Route::post('/project-notes/ledgers', [ProjectMaterialNoteController::class, 'storeLedger'])->name('project-notes.ledgers.store');
    Route::get('/project-notes/ledgers/{ledger}', [ProjectMaterialNoteController::class, 'showLedger'])->name('project-notes.ledgers.show');
    Route::put('/project-notes/ledgers/{ledger}', [ProjectMaterialNoteController::class, 'updateLedger'])->name('project-notes.ledgers.update');
    Route::delete('/project-notes/ledgers/{ledger}', [ProjectMaterialNoteController::class, 'destroyLedger'])->name('project-notes.ledgers.destroy');
    Route::get('/project-notes/ledgers/{ledger}/export', [ProjectMaterialNoteController::class, 'exportSingleMaterial'])->name('project-notes.ledgers.export');
    Route::get('/project-notes/ledgers/{ledger}/print', [ProjectMaterialNoteController::class, 'printSingleMaterial'])->name('project-notes.ledgers.print');

    Route::post('/project-notes/ledgers/{ledger}/entries', [ProjectMaterialNoteController::class, 'storeEntry'])->name('project-notes.entries.store');
    Route::put('/project-notes/entries/{entry}', [ProjectMaterialNoteController::class, 'updateEntry'])->name('project-notes.entries.update');
    Route::delete('/project-notes/entries/{entry}', [ProjectMaterialNoteController::class, 'destroyEntry'])->name('project-notes.entries.destroy');

    Route::post('/project-notes/rentals', [ProjectMaterialNoteController::class, 'storeToolRental'])->name('project-notes.rentals.store');
    Route::get('/project-notes/rentals/{rental}', [ProjectMaterialNoteController::class, 'showRental'])->name('project-notes.rentals.show');
    Route::put('/project-notes/rentals/{toolRental}', [ProjectMaterialNoteController::class, 'updateToolRental'])->name('project-notes.rentals.update');
    Route::delete('/project-notes/rentals/{toolRental}', [ProjectMaterialNoteController::class, 'destroyToolRental'])->name('project-notes.rentals.destroy');
    Route::post('/project-notes/rentals/{rental}/logs', [ProjectMaterialNoteController::class, 'storeRentalLog'])->name('project-notes.rental-logs.store');
    Route::put('/project-notes/rental-logs/{log}', [ProjectMaterialNoteController::class, 'updateRentalLog'])->name('project-notes.rental-logs.update');
    Route::delete('/project-notes/rental-logs/{log}', [ProjectMaterialNoteController::class, 'destroyRentalLog'])->name('project-notes.rental-logs.destroy');

    // Pemindahan / Mobilisasi Barang & Alat Antar Proyek (Faperta dll)
    Route::post('/project-notes/transfers', [ProjectMaterialNoteController::class, 'storeTransfer'])->name('project-notes.transfers.store');
    Route::get('/project-notes/transfers/{transfer}', [ProjectMaterialNoteController::class, 'showTransfer'])->name('project-notes.transfers.show');
    Route::put('/project-notes/transfers/{transfer}', [ProjectMaterialNoteController::class, 'updateTransfer'])->name('project-notes.transfers.update');
    Route::delete('/project-notes/transfers/{transfer}', [ProjectMaterialNoteController::class, 'destroyTransfer'])->name('project-notes.transfers.destroy');
    Route::post('/project-notes/transfers/{transfer}/items', [ProjectMaterialNoteController::class, 'storeTransferItem'])->name('project-notes.transfer-items.store');
    Route::put('/project-notes/transfer-items/{item}', [ProjectMaterialNoteController::class, 'updateTransferItem'])->name('project-notes.transfer-items.update');
    Route::delete('/project-notes/transfer-items/{item}', [ProjectMaterialNoteController::class, 'destroyTransferItem'])->name('project-notes.transfer-items.destroy');

    // Catatan Material Curah Lapangan (Pasir, Batu, Ritase - SUPRI model)
    Route::post('/project-notes/bulk-materials', [ProjectMaterialNoteController::class, 'storeBulkMaterial'])->name('project-notes.bulk.store');
    Route::get('/project-notes/bulk-materials/{bulkMaterial}', [ProjectMaterialNoteController::class, 'showBulkMaterial'])->name('project-notes.bulk.show');
    Route::put('/project-notes/bulk-materials/{bulkMaterial}', [ProjectMaterialNoteController::class, 'updateBulkMaterial'])->name('project-notes.bulk.update');
    Route::delete('/project-notes/bulk-materials/{bulkMaterial}', [ProjectMaterialNoteController::class, 'destroyBulkMaterial'])->name('project-notes.bulk.destroy');
    Route::get('/project-notes/bulk-materials/{bulkMaterial}/print', [ProjectMaterialNoteController::class, 'printBulkMaterial'])->name('project-notes.bulk.print');
    Route::get('/project-notes/bulk-materials/{bulkMaterial}/export', [ProjectMaterialNoteController::class, 'exportBulkMaterial'])->name('project-notes.bulk.export');
    Route::post('/project-notes/bulk-materials/{bulkMaterial}/items', [ProjectMaterialNoteController::class, 'storeBulkItem'])->name('project-notes.bulk-items.store');
    Route::put('/project-notes/bulk-items/{item}', [ProjectMaterialNoteController::class, 'updateBulkItem'])->name('project-notes.bulk-items.update');
    Route::delete('/project-notes/bulk-items/{item}', [ProjectMaterialNoteController::class, 'destroyBulkItem'])->name('project-notes.bulk-items.destroy');

    // 1/1 Exports & Prints
    Route::get('/project-notes/export-material', [ProjectMaterialNoteController::class, 'exportMaterial'])->name('project-notes.export-material');
    Route::get('/project-notes/print-material', [ProjectMaterialNoteController::class, 'printMaterial'])->name('project-notes.print-material');
    Route::get('/project-notes/export-rentals', [ProjectMaterialNoteController::class, 'exportRentals'])->name('project-notes.export-rentals');
    Route::get('/project-notes/print-rentals', [ProjectMaterialNoteController::class, 'printRentals'])->name('project-notes.print-rentals');

    // Combined Weekly (for backward compatibility)
    Route::get('/project-notes/export-weekly', [ProjectMaterialNoteController::class, 'exportWeekly'])->name('project-notes.export-weekly');
    Route::get('/project-notes/print-weekly', [ProjectMaterialNoteController::class, 'printWeekly'])->name('project-notes.print-weekly');

    // Payments
    Route::post('/payments/topup-balance', [PaymentController::class, 'topupBalance'])->name('payments.topupBalance');
    Route::post('/payments/request-balance', [PaymentController::class, 'requestBalance'])->name('payments.requestBalance');
    Route::get('/payments/balance-requests', [PaymentController::class, 'balanceRequestsIndex'])->name('payments.balance-requests.index');
    Route::get('/payments/balance-requests/{balanceRequest}', [PaymentController::class, 'showBalanceRequest'])->name('payments.balance-requests.show');
    Route::get('/payments/balance-requests/{balanceRequest}/print', [PaymentController::class, 'printBalanceRequest'])->name('payments.balance-requests.print');
    Route::get('/payments/balance-requests/{balanceRequest}/proof', [PaymentController::class, 'downloadBalanceRequestProof'])->name('payments.balance-requests.proof');
    Route::post('/payments/balance-requests/{balanceRequest}/approve', [PaymentController::class, 'approveBalanceRequest'])->name('payments.approveBalanceRequest');
    Route::post('/payments/balance-requests/{balanceRequest}/upload-proof', [PaymentController::class, 'uploadBalanceRequestProof'])->name('payments.balance-requests.upload-proof');
    Route::post('/payments/balance-requests/{balanceRequest}/reject', [PaymentController::class, 'rejectBalanceRequest'])->name('payments.rejectBalanceRequest');
    Route::resource('payments', PaymentController::class)->only(['index','create','store','show']);
    Route::post('/payments/{payment}/verify', [PaymentController::class, 'verify'])->name('payments.verify');
    Route::post('/payments/{payment}/reject', [PaymentController::class, 'reject'])->name('payments.reject');

    // Pengajuan Kas Saldo Proyek (Khusus Lapangan ke Admin Pengadaan Pusat)
    Route::get('/project-balance-requests', [ProjectBalanceRequestController::class, 'index'])->name('project-balance-requests.index');
    Route::get('/project-balance-requests/create', [ProjectBalanceRequestController::class, 'create'])->name('project-balance-requests.create');
    Route::post('/project-balance-requests', [ProjectBalanceRequestController::class, 'store'])->name('project-balance-requests.store');
    Route::get('/project-balance-requests/{balanceRequest}', [ProjectBalanceRequestController::class, 'show'])->name('project-balance-requests.show');
    Route::get('/project-balance-requests/{balanceRequest}/print', [ProjectBalanceRequestController::class, 'print'])->name('project-balance-requests.print');
    Route::get('/project-balance-requests/{balanceRequest}/proof', [PaymentController::class, 'downloadBalanceRequestProof'])->name('project-balance-requests.proof');
    Route::post('/project-balance-requests/{balanceRequest}/approve', [ProjectBalanceRequestController::class, 'approve'])->name('project-balance-requests.approve');
    Route::post('/project-balance-requests/{balanceRequest}/reject', [ProjectBalanceRequestController::class, 'reject'])->name('project-balance-requests.reject');

    // Admin: Users, Roles, Warehouses, Projects
    Route::resource('users', UserController::class);
    Route::resource('roles', RoleController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::resource('warehouses', WarehouseController::class)->except(['show']);
    Route::resource('projects', ProjectController::class)->except(['show']);

    // Secure Internal Document Attachments
    Route::get('/secure-attachments/{path}', [SecureAttachmentController::class, 'show'])
        ->where('path', '.*')
        ->name('secure.attachments.show');
});

// PWA & Service Worker Endpoints
Route::get('/manifest.json', function () {
    return response(file_get_contents(public_path('manifest.json')), 200, [
        'Content-Type' => 'application/json',
    ]);
});

Route::get('/sw.js', function () {
    return response(file_get_contents(public_path('sw.js')), 200, [
        'Content-Type' => 'application/javascript',
    ]);
});

require __DIR__.'/auth.php';
