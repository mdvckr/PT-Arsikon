<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$poi = App\Models\PurchaseOrderItem::find(2);
echo json_encode($poi->toArray(), JSON_PRETTY_PRINT);
