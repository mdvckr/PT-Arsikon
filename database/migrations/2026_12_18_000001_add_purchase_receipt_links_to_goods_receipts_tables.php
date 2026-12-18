<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasColumn('goods_receipts', 'purchase_receipt_id')) {
            Schema::table('goods_receipts', function (Blueprint $table) {
                $table->foreignId('purchase_receipt_id')
                    ->nullable()
                    ->after('material_request_id')
                    ->constrained('purchase_receipts')
                    ->nullOnDelete();
            });
        }

        if (!Schema::hasColumn('goods_receipt_items', 'purchase_receipt_item_id')) {
            Schema::table('goods_receipt_items', function (Blueprint $table) {
                $table->foreignId('purchase_receipt_item_id')
                    ->nullable()
                    ->after('material_request_item_id')
                    ->constrained('purchase_receipt_items')
                    ->nullOnDelete();
            });
        }

        if (!Schema::hasColumn('purchase_receipt_items', 'qty_received')) {
            Schema::table('purchase_receipt_items', function (Blueprint $table) {
                $table->decimal('qty_received', 12, 2)->default(0.00)->after('quantity');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('goods_receipt_items', 'purchase_receipt_item_id')) {
            Schema::table('goods_receipt_items', function (Blueprint $table) {
                $table->dropConstrainedForeignId('purchase_receipt_item_id');
            });
        }

        if (Schema::hasColumn('goods_receipts', 'purchase_receipt_id')) {
            Schema::table('goods_receipts', function (Blueprint $table) {
                $table->dropConstrainedForeignId('purchase_receipt_id');
            });
        }

        if (Schema::hasColumn('purchase_receipt_items', 'qty_received')) {
            Schema::table('purchase_receipt_items', function (Blueprint $table) {
                $table->dropColumn('qty_received');
            });
        }
    }
};