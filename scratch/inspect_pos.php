<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$pos = App\Models\PurchaseOrder::with(['items', 'goodsReceipts'])->get()->map(function($po) {
    return [
        'id' => $po->id,
        'po_number' => $po->po_number,
        'status' => $po->status,
        'items' => $po->items->map(fn($it) => [
            'id' => $it->id,
            'name' => $it->displayName(),
            'qty' => $it->quantity,
            'received' => $it->received_qty,
            'outstanding' => $it->outstanding,
        ]),
        'gr_count' => $po->goodsReceipts->count(),
    ];
});
echo json_encode($pos, JSON_PRETTY_PRINT);
