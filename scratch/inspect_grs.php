<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$grs = App\Models\GoodsReceipt::with('items')->get()->map(function($gr) {
    return [
        'id' => $gr->id,
        'receipt_number' => $gr->receipt_number,
        'po_id' => $gr->purchase_order_id,
        'status' => $gr->status,
        'items' => $gr->items->map(fn($it) => [
            'id' => $it->id,
            'name' => $it->item_name,
            'mat_id' => $it->material_id,
            'tool_id' => $it->tool_id,
            'qty_shipped' => $it->qty_shipped,
            'qty_received' => $it->qty_received,
            'qty_missing' => $it->qty_missing,
            'missing_action' => $it->missing_action,
        ]),
    ];
});
echo json_encode($grs, JSON_PRETTY_PRINT);
