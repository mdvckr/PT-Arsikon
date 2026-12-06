<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchase_order_items', function (Blueprint $table) {
            if (!Schema::hasColumn('purchase_order_items', 'is_ppn')) {
                $table->boolean('is_ppn')->default(false)->after('subtotal');
            }
            if (!Schema::hasColumn('purchase_order_items', 'ppn_method')) {
                $table->string('ppn_method', 20)->default('none')->after('is_ppn');
            }
            if (!Schema::hasColumn('purchase_order_items', 'ppn_rate')) {
                $table->decimal('ppn_rate', 5, 2)->default(0)->after('ppn_method');
            }
            if (!Schema::hasColumn('purchase_order_items', 'dpp_amount')) {
                $table->decimal('dpp_amount', 15, 2)->default(0)->after('ppn_rate');
            }
            if (!Schema::hasColumn('purchase_order_items', 'ppn_amount')) {
                $table->decimal('ppn_amount', 15, 2)->default(0)->after('dpp_amount');
            }
            if (!Schema::hasColumn('purchase_order_items', 'total_price')) {
                $table->decimal('total_price', 15, 2)->default(0)->after('ppn_amount');
            }
        });

        Schema::table('purchase_orders', function (Blueprint $table) {
            if (!Schema::hasColumn('purchase_orders', 'non_ppn_subtotal_amount')) {
                $table->decimal('non_ppn_subtotal_amount', 15, 2)->default(0)->after('ppn_amount');
            }
        });

        // Backfill existing PO items using their parent PO tax settings so existing data remains consistent
        $orders = DB::table('purchase_orders')
            ->select('id', 'ppn_method', 'ppn_rate', 'subtotal_amount', 'total_amount')
            ->get();

        foreach ($orders as $po) {
            $method = in_array($po->ppn_method, ['exclude', 'include', 'none'], true) ? $po->ppn_method : 'none';
            $rate = $method === 'none' ? 0.0 : round(max(0.0, min(100.0, (float) ($po->ppn_rate ?? 0))), 2);
            $isPpn = ($method !== 'none');

            $items = DB::table('purchase_order_items')
                ->where('purchase_order_id', $po->id)
                ->get();

            $nonPpnSub = 0.0;
            $dppSum = 0.0;
            $ppnSum = 0.0;
            $subSum = 0.0;
            $grandTotal = 0.0;

            foreach ($items as $item) {
                $sub = (float) $item->subtotal > 0
                    ? (float) $item->subtotal
                    : round((float) $item->quantity * (float) $item->unit_price, 2);

                if ($isPpn && $method === 'exclude') {
                    $dpp = $sub;
                    $ppn = $rate > 0 ? round($dpp * ($rate / 100), 0) : 0.0;
                    $totalPrice = round($sub + $ppn, 2);
                } elseif ($isPpn && $method === 'include') {
                    $totalPrice = $sub;
                    $dpp = $rate > 0 ? round($sub / (1 + ($rate / 100)), 0) : $sub;
                    $ppn = round($sub - $dpp, 2);
                } else {
                    $dpp = 0.0;
                    $ppn = 0.0;
                    $totalPrice = $sub;
                    $nonPpnSub += $sub;
                }

                $subSum += $sub;
                $dppSum += $dpp;
                $ppnSum += $ppn;
                $grandTotal += $totalPrice;

                DB::table('purchase_order_items')
                    ->where('id', $item->id)
                    ->update([
                        'subtotal'    => $sub,
                        'is_ppn'      => $isPpn,
                        'ppn_method'  => $method,
                        'ppn_rate'    => $rate,
                        'dpp_amount'  => $dpp,
                        'ppn_amount'  => $ppn,
                        'total_price' => $totalPrice,
                    ]);
            }

            if ($items->count() > 0) {
                DB::table('purchase_orders')
                    ->where('id', $po->id)
                    ->update([
                        'non_ppn_subtotal_amount' => round($nonPpnSub, 2),
                    ]);
            } else {
                DB::table('purchase_orders')
                    ->where('id', $po->id)
                    ->update([
                        'non_ppn_subtotal_amount' => $isPpn ? 0.0 : (float) ($po->subtotal_amount ?: $po->total_amount ?: 0),
                    ]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('purchase_orders', function (Blueprint $table) {
            if (Schema::hasColumn('purchase_orders', 'non_ppn_subtotal_amount')) {
                $table->dropColumn('non_ppn_subtotal_amount');
            }
        });

        Schema::table('purchase_order_items', function (Blueprint $table) {
            foreach (['ppn_amount', 'dpp_amount', 'ppn_rate', 'ppn_method', 'is_ppn'] as $col) {
                if (Schema::hasColumn('purchase_order_items', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
