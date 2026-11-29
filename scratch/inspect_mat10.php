<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$mat = App\Models\Material::find(10);
echo json_encode($mat->toArray(), JSON_PRETTY_PRINT);
