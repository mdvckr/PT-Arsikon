<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->string('ppn_method', 20)->default('none')->after('expected_delivery');
            $table->decimal('ppn_rate', 5, 2)->default(0)->after('ppn_method');
            $table->decimal('subtotal_amount', 15, 2)->default(0)->after('ppn_rate');
            $table->decimal('dpp_amount', 15, 2)->default(0)->after('subtotal_amount');
            $table->decimal('ppn_amount', 15, 2)->default(0)->after('dpp_amount');
        });

        // Backfill transaksi PO lama sebagai snapshot tanpa PPN agar konsisten
        DB::table('purchase_orders')->update([
            'ppn_method'      => 'none',
            'ppn_rate'        => 0,
            'subtotal_amount' => DB::raw('total_amount'),
            'dpp_amount'      => DB::raw('total_amount'),
            'ppn_amount'      => 0,
        ]);
    }

    public function down(): void
    {
        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->dropColumn([
                'ppn_method',
                'ppn_rate',
                'subtotal_amount',
                'dpp_amount',
                'ppn_amount',
            ]);
        });
    }
};
