<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchase_receipts', function (Blueprint $table) {
            if (!Schema::hasColumn('purchase_receipts', 'due_date')) {
                $table->date('due_date')->nullable()->after('receipt_date');
            }
            if (!Schema::hasColumn('purchase_receipts', 'settlement_source')) {
                $table->string('settlement_source', 50)->nullable()->after('payment_source');
            }
        });
    }

    public function down(): void
    {
        Schema::table('purchase_receipts', function (Blueprint $table) {
            if (Schema::hasColumn('purchase_receipts', 'settlement_source')) {
                $table->dropColumn('settlement_source');
            }
            if (Schema::hasColumn('purchase_receipts', 'due_date')) {
                $table->dropColumn('due_date');
            }
        });
    }
};
