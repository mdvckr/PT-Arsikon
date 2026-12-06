<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Tarif Default PPN (%)
    |--------------------------------------------------------------------------
    |
    | Nilai awal tarif PPN untuk pengisian form Purchase Order baru.
    | Pengguna tetap dapat mengubah tarif ini per transaksi dan nilainya
    | disimpan sebagai snapshot pada masing-masing Purchase Order.
    |
    */
    'default_ppn_rate' => (float) env('DEFAULT_PPN_RATE', 11),
];
