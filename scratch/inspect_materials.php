<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$materials = App\Models\Material::all(['id', 'name', 'type', 'brand', 'size', 'sku'])->toArray();
echo json_encode($materials, JSON_PRETTY_PRINT);
