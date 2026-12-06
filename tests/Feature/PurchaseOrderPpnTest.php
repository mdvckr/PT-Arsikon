<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\GoodsReceipt;
use App\Models\GoodsReceiptItem;
use App\Models\Material;
use App\Models\MaterialRequest;
use App\Models\MaterialRequestItem;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PurchaseOrderPpnTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminPO;
    protected User $fieldUser;
    protected Supplier $supplier;
    protected Warehouse $warehouse;
    protected Material $materialA;
    protected Material $materialB;
    protected Material $materialC;
    protected MaterialRequest $mr;
    protected MaterialRequestItem $mrItemA;
    protected MaterialRequestItem $mrItemB;
    protected MaterialRequestItem $mrItemC;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);
        $this->seed(MasterDataSeeder::class);

        $this->adminPO = User::firstOrCreate(
            ['email' => 'admin.po.ppn@example.com'],
            ['name' => 'Admin Pengadaan PPN', 'password' => bcrypt('password')]
        );
        $this->adminPO->syncRoles(['Admin Pengadaan']);

        $poLapanganRole = Role::firstOrCreate(['name' => 'Admin Pengadaan Proyek', 'guard_name' => 'web']);
        $poLapanganRole->givePermissionTo('view purchase orders');

        $this->fieldUser = User::firstOrCreate(
            ['email' => 'po.lapangan.ppn@example.com'],
            ['name' => 'Admin Lapangan PPN', 'password' => bcrypt('password')]
        );
        $this->fieldUser->syncRoles(['Admin Pengadaan Proyek']);

        $this->supplier = Supplier::create([
            'name' => 'PT Sumber Baja Makmur',
            'phone' => '081299988877',
        ]);

        $this->warehouse = Warehouse::create([
            'name' => 'Gudang Pusat PPN',
            'code' => 'WH-PST-PPN',
            'is_central' => true,
            'is_active' => true,
        ]);

        $category = Category::where('type', 'material')->first();
        $unit = Unit::first();

        $this->materialA = Material::create([
            'sku' => 'MAT-PPN-A',
            'name' => 'Barang A Semen',
            'category_id' => $category->id,
            'unit_id' => $unit->id,
        ]);

        $this->materialB = Material::create([
            'sku' => 'MAT-PPN-B',
            'name' => 'Barang B Besi',
            'category_id' => $category->id,
            'unit_id' => $unit->id,
        ]);

        $this->materialC = Material::create([
            'sku' => 'MAT-PPN-C',
            'name' => 'Barang C Pasir',
            'category_id' => $category->id,
            'unit_id' => $unit->id,
        ]);

        $this->mr = MaterialRequest::create([
            'request_number' => 'MR-PPN-001',
            'from_warehouse_id' => $this->warehouse->id,
            'to_warehouse_id' => $this->warehouse->id,
            'requested_by_user_id' => $this->adminPO->id,
            'status' => 'approved',
        ]);

        $this->mrItemA = MaterialRequestItem::create([
            'material_request_id' => $this->mr->id,
            'material_id' => $this->materialA->id,
            'qty_requested' => 100,
            'qty_approved' => 100,
            'qty_ordered' => 0,
            'fulfillment' => 'purchase',
        ]);

        $this->mrItemB = MaterialRequestItem::create([
            'material_request_id' => $this->mr->id,
            'material_id' => $this->materialB->id,
            'qty_requested' => 100,
            'qty_approved' => 100,
            'qty_ordered' => 0,
            'fulfillment' => 'purchase',
        ]);

        $this->mrItemC = MaterialRequestItem::create([
            'material_request_id' => $this->mr->id,
            'material_id' => $this->materialC->id,
            'qty_requested' => 100,
            'qty_approved' => 100,
            'qty_ordered' => 0,
            'fulfillment' => 'purchase',
        ]);
    }

    protected function makePayload(array $overrides = []): array
    {
        return array_merge([
            'supplier_id'           => $this->supplier->id,
            'delivery_warehouse_id' => $this->warehouse->id,
            'material_request_id'   => $this->mr->id,
            'risk_bearer'           => 'buyer',
            'order_date'            => now()->toDateString(),
            'payment_condition'     => 'unpaid',
            'items'                 => [
                [
                    'material_id'              => $this->materialA->id,
                    'material_request_item_id' => $this->mrItemA->id,
                    'quantity'                 => 10,
                    'unit_price'               => 100000,
                    'is_ppn'                   => '1',
                    'ppn_method'               => 'exclude',
                    'ppn_rate'                 => 11,
                    'notes'                    => 'Standar SNI',
                ],
            ],
        ], $overrides);
    }

    public function test_mixed_per_item_ppn_scenario_matches_expected_totals(): void
    {
        // Skenario pengguna:
        // Barang A: 12 x 100.000, PPN 11% (Belum Termasuk PPN) -> DPP 1.200.000, PPN 132.000, Total 1.332.000
        // Barang B: 11 x 100.000, PPN 11% (Belum Termasuk PPN) -> DPP 1.100.000, PPN 121.000, Total 1.221.000
        // Barang C: 12 x 200.000, Tidak Dikenakan PPN          -> DPP 0,         PPN 0,       Total 2.400.000
        $response = $this->actingAs($this->adminPO)->post(
            route('purchase-orders.store'),
            $this->makePayload([
                'items' => [
                    [
                        'material_id'              => $this->materialA->id,
                        'material_request_item_id' => $this->mrItemA->id,
                        'quantity'                 => 12,
                        'unit_price'               => 100000,
                        'is_ppn'                   => '1',
                        'ppn_method'               => 'exclude',
                        'ppn_rate'                 => 11,
                    ],
                    [
                        'material_id'              => $this->materialB->id,
                        'material_request_item_id' => $this->mrItemB->id,
                        'quantity'                 => 11,
                        'unit_price'               => 100000,
                        'is_ppn'                   => '1',
                        'ppn_method'               => 'exclude',
                        'ppn_rate'                 => 11,
                    ],
                    [
                        'material_id'              => $this->materialC->id,
                        'material_request_item_id' => $this->mrItemC->id,
                        'quantity'                 => 12,
                        'unit_price'               => 200000,
                        'is_ppn'                   => '0',
                        'ppn_method'               => 'exclude', // Harus diabaikan karena is_ppn = 0
                        'ppn_rate'                 => 11,
                    ],
                ],
            ])
        );

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();

        $po = PurchaseOrder::with('items')->latest('id')->first();
        $this->assertNotNull($po);

        // Ringkasan PO gabungan
        $this->assertEquals(4700000.0, (float) $po->subtotal_amount);
        $this->assertEquals(2300000.0, (float) $po->dpp_amount);
        $this->assertEquals(253000.0, (float) $po->ppn_amount);
        $this->assertEquals(2400000.0, (float) $po->non_ppn_subtotal_amount);
        $this->assertEquals(4953000.0, (float) $po->total_amount);
        $this->assertEquals('11%', $po->ppn_rate_summary_label);

        // Snapshot per item
        $itemA = $po->items->firstWhere('material_id', $this->materialA->id);
        $itemB = $po->items->firstWhere('material_id', $this->materialB->id);
        $itemC = $po->items->firstWhere('material_id', $this->materialC->id);

        $this->assertTrue($itemA->is_ppn);
        $this->assertEquals('exclude', $itemA->ppn_method);
        $this->assertEquals(11.0, (float) $itemA->ppn_rate);
        $this->assertEquals(1200000.0, (float) $itemA->dpp_amount);
        $this->assertEquals(132000.0, (float) $itemA->ppn_amount);
        $this->assertEquals(1332000.0, (float) $itemA->total_price);

        $this->assertTrue($itemB->is_ppn);
        $this->assertEquals(1100000.0, (float) $itemB->dpp_amount);
        $this->assertEquals(121000.0, (float) $itemB->ppn_amount);
        $this->assertEquals(1221000.0, (float) $itemB->total_price);

        $this->assertFalse($itemC->is_ppn);
        $this->assertEquals('none', $itemC->ppn_method);
        $this->assertEquals(0.0, (float) $itemC->ppn_rate);
        $this->assertEquals(0.0, (float) $itemC->dpp_amount);
        $this->assertEquals(0.0, (float) $itemC->ppn_amount);
        $this->assertEquals(2400000.0, (float) $itemC->total_price);
    }

    public function test_per_item_include_and_exclude_and_custom_rates_work_together(): void
    {
        // Barang A: 10 x 111.000 = 1.110.000, include PPN 11% -> DPP 1.000.000, PPN 110.000, Total 1.110.000
        // Barang B: 10 x 100.000 = 1.000.000, exclude PPN 12% -> DPP 1.000.000, PPN 120.000, Total 1.120.000
        $response = $this->actingAs($this->adminPO)->post(
            route('purchase-orders.store'),
            $this->makePayload([
                'items' => [
                    [
                        'material_id'              => $this->materialA->id,
                        'material_request_item_id' => $this->mrItemA->id,
                        'quantity'                 => 10,
                        'unit_price'               => 111000,
                        'is_ppn'                   => '1',
                        'ppn_method'               => 'include',
                        'ppn_rate'                 => 11,
                    ],
                    [
                        'material_id'              => $this->materialB->id,
                        'material_request_item_id' => $this->mrItemB->id,
                        'quantity'                 => 10,
                        'unit_price'               => 100000,
                        'is_ppn'                   => '1',
                        'ppn_method'               => 'exclude',
                        'ppn_rate'                 => 12,
                    ],
                ],
            ])
        );

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();

        $po = PurchaseOrder::with('items')->latest('id')->first();
        $this->assertEquals('mixed', $po->ppn_method);
        $this->assertEquals(2110000.0, (float) $po->subtotal_amount);
        $this->assertEquals(2000000.0, (float) $po->dpp_amount);
        $this->assertEquals(230000.0, (float) $po->ppn_amount);
        $this->assertEquals(0.0, (float) $po->non_ppn_subtotal_amount);
        $this->assertEquals(2230000.0, (float) $po->total_amount);
        $this->assertEquals('11%, 12%', $po->ppn_rate_summary_label);

        // Rounding check on non-divisible include amount
        $rounded = PurchaseOrderItem::calculateTaxBreakdown(1, 1000000, true, PurchaseOrder::PPN_INCLUDE, 11);
        $this->assertEquals(1000000.0, $rounded['total_price']);
        $this->assertEquals(900901.0, $rounded['dpp_amount']);
        $this->assertEquals(99099.0, $rounded['ppn_amount']);
        $this->assertEquals($rounded['total_price'], $rounded['dpp_amount'] + $rounded['ppn_amount']);
    }

    public function test_per_item_ppn_validation_rejects_invalid_method_and_rate(): void
    {
        $badMethod = $this->actingAs($this->adminPO)->post(
            route('purchase-orders.store'),
            $this->makePayload([
                'items' => [
                    [
                        'material_id'              => $this->materialA->id,
                        'material_request_item_id' => $this->mrItemA->id,
                        'quantity'                 => 10,
                        'unit_price'               => 100000,
                        'is_ppn'                   => '1',
                        'ppn_method'               => 'invalid',
                        'ppn_rate'                 => 11,
                    ],
                ],
            ])
        );
        $badMethod->assertSessionHasErrors('items.0.ppn_method');

        $negativeRate = $this->actingAs($this->adminPO)->post(
            route('purchase-orders.store'),
            $this->makePayload([
                'items' => [
                    [
                        'material_id'              => $this->materialA->id,
                        'material_request_item_id' => $this->mrItemA->id,
                        'quantity'                 => 10,
                        'unit_price'               => 100000,
                        'is_ppn'                   => '1',
                        'ppn_method'               => 'exclude',
                        'ppn_rate'                 => -5,
                    ],
                ],
            ])
        );
        $negativeRate->assertSessionHasErrors('items.0.ppn_rate');

        $missingRate = $this->actingAs($this->adminPO)->post(
            route('purchase-orders.store'),
            $this->makePayload([
                'items' => [
                    [
                        'material_id'              => $this->materialA->id,
                        'material_request_item_id' => $this->mrItemA->id,
                        'quantity'                 => 10,
                        'unit_price'               => 100000,
                        'is_ppn'                   => '1',
                        'ppn_method'               => 'exclude',
                        'ppn_rate'                 => '',
                    ],
                ],
            ])
        );
        $missingRate->assertSessionHasErrors('items.0.ppn_rate');
    }

    public function test_dp_validation_uses_aggregated_per_item_post_ppn_total(): void
    {
        // Barang A: 1.000.000 + PPN 11% (110.000) = 1.110.000
        // Barang B: 500.000 Non-PPN = 500.000 -> Total PO = 1.610.000
        $okResponse = $this->actingAs($this->adminPO)->post(
            route('purchase-orders.store'),
            $this->makePayload([
                'payment_condition' => 'dp',
                'dp_amount'         => 1600000,
                'items'             => [
                    [
                        'material_id'              => $this->materialA->id,
                        'material_request_item_id' => $this->mrItemA->id,
                        'quantity'                 => 10,
                        'unit_price'               => 100000,
                        'is_ppn'                   => '1',
                        'ppn_method'               => 'exclude',
                        'ppn_rate'                 => 11,
                    ],
                    [
                        'material_id'              => $this->materialB->id,
                        'material_request_item_id' => $this->mrItemB->id,
                        'quantity'                 => 5,
                        'unit_price'               => 100000,
                        'is_ppn'                   => '0',
                    ],
                ],
            ])
        );
        $okResponse->assertRedirect();
        $okResponse->assertSessionHasNoErrors();

        $failExceed = $this->actingAs($this->adminPO)->post(
            route('purchase-orders.store'),
            $this->makePayload([
                'payment_condition' => 'dp',
                'dp_amount'         => 1620000,
                'items'             => [
                    [
                        'material_id'              => $this->materialA->id,
                        'material_request_item_id' => $this->mrItemA->id,
                        'quantity'                 => 10,
                        'unit_price'               => 100000,
                        'is_ppn'                   => '1',
                        'ppn_method'               => 'exclude',
                        'ppn_rate'                 => 11,
                    ],
                    [
                        'material_id'              => $this->materialB->id,
                        'material_request_item_id' => $this->mrItemB->id,
                        'quantity'                 => 5,
                        'unit_price'               => 100000,
                        'is_ppn'                   => '0',
                    ],
                ],
            ])
        );
        $failExceed->assertSessionHasErrors('dp_amount');
    }

    public function test_edit_and_update_recalculates_per_item_ppn_and_keeps_snapshot_isolated(): void
    {
        $this->actingAs($this->adminPO)->post(
            route('purchase-orders.store'),
            $this->makePayload([
                'items' => [
                    [
                        'material_id'              => $this->materialA->id,
                        'material_request_item_id' => $this->mrItemA->id,
                        'quantity'                 => 10,
                        'unit_price'               => 100000,
                        'is_ppn'                   => '1',
                        'ppn_method'               => 'exclude',
                        'ppn_rate'                 => 11,
                    ],
                ],
            ])
        );

        $po = PurchaseOrder::with('items')->latest('id')->first();
        $this->assertEquals(1110000.0, (float) $po->total_amount);

        // Changing global config tax rate must NOT affect old PO item snapshot
        config(['tax.default_ppn_rate' => 12]);
        $po->refresh();
        $this->assertEquals(11.0, (float) $po->items->first()->ppn_rate);
        $this->assertEquals(110000.0, (float) $po->ppn_amount);

        // Edit page loads existing per-item PPN state cleanly
        $editResp = $this->actingAs($this->adminPO)->get(route('purchase-orders.edit', $po));
        $editResp->assertStatus(200);
        $editResp->assertSee('Pajak (PPN)');
        $editResp->assertSee('Ringkasan Pembayaran Purchase Order');

        // Update switches Barang A to include 12% and adds non-PPN Barang B
        $updateResponse = $this->actingAs($this->adminPO)->put(
            route('purchase-orders.update', $po),
            $this->makePayload([
                'items' => [
                    [
                        'material_id'              => $this->materialA->id,
                        'material_request_item_id' => $this->mrItemA->id,
                        'quantity'                 => 10,
                        'unit_price'               => 112000,
                        'is_ppn'                   => '1',
                        'ppn_method'               => 'include',
                        'ppn_rate'                 => 12,
                    ],
                    [
                        'material_id'              => $this->materialB->id,
                        'material_request_item_id' => $this->mrItemB->id,
                        'quantity'                 => 5,
                        'unit_price'               => 100000,
                        'is_ppn'                   => '0',
                    ],
                ],
            ])
        );

        $updateResponse->assertRedirect(route('purchase-orders.show', $po));
        $updateResponse->assertSessionHas('success');
        $po->refresh()->load('items');
        $this->assertEquals(1620000.0, (float) $po->subtotal_amount);
        $this->assertEquals(1000000.0, (float) $po->dpp_amount);
        $this->assertEquals(120000.0, (float) $po->ppn_amount);
        $this->assertEquals(500000.0, (float) $po->non_ppn_subtotal_amount);
        $this->assertEquals(1620000.0, (float) $po->total_amount);
    }

    public function test_nilai_sah_calculates_proportional_ppn_only_on_taxed_exclude_items(): void
    {
        // PO campuran: Item A (exclude 11%, qty 10 x 100k -> recv 5 = 555k), Item C (Non-PPN, qty 10 x 200k -> recv 5 = 1.000k)
        $po = PurchaseOrder::create([
            'supplier_id'             => $this->supplier->id,
            'delivery_warehouse_id'   => $this->warehouse->id,
            'created_by'              => $this->adminPO->id,
            'status'                  => 'partial_received',
            'order_date'              => now()->toDateString(),
            'ppn_method'              => 'exclude',
            'ppn_rate'                => 11,
            'subtotal_amount'         => 3000000,
            'dpp_amount'              => 1000000,
            'ppn_amount'              => 110000,
            'non_ppn_subtotal_amount' => 2000000,
            'total_amount'            => 3110000,
        ]);

        $itemTaxed = PurchaseOrderItem::create([
            'purchase_order_id' => $po->id,
            'material_id'       => $this->materialA->id,
            'quantity'          => 10,
            'unit_price'        => 100000,
            'subtotal'          => 1000000,
            'is_ppn'            => true,
            'ppn_method'        => 'exclude',
            'ppn_rate'          => 11,
            'dpp_amount'        => 1000000,
            'ppn_amount'        => 110000,
            'total_price'       => 1110000,
            'received_qty'      => 5,
        ]);

        $itemNonPpn = PurchaseOrderItem::create([
            'purchase_order_id' => $po->id,
            'material_id'       => $this->materialC->id,
            'quantity'          => 10,
            'unit_price'        => 200000,
            'subtotal'          => 2000000,
            'is_ppn'            => false,
            'ppn_method'        => 'none',
            'ppn_rate'          => 0,
            'dpp_amount'        => 0,
            'ppn_amount'        => 0,
            'total_price'       => 2000000,
            'received_qty'      => 5,
        ]);

        $gr = GoodsReceipt::create([
            'receipt_number'      => 'GR-PPN-MIX-01',
            'purchase_order_id'   => $po->id,
            'supplier_id'         => $this->supplier->id,
            'warehouse_id'        => $this->warehouse->id,
            'received_by_user_id' => $this->adminPO->id,
            'receipt_date'        => now()->toDateString(),
            'status'              => 'confirmed',
        ]);

        GoodsReceiptItem::create([
            'goods_receipt_id'       => $gr->id,
            'purchase_order_item_id' => $itemTaxed->id,
            'material_id'            => $this->materialA->id,
            'qty_received'           => 5,
        ]);

        GoodsReceiptItem::create([
            'goods_receipt_id'       => $gr->id,
            'purchase_order_item_id' => $itemNonPpn->id,
            'material_id'            => $this->materialC->id,
            'qty_received'           => 5,
        ]);

        // Nilai sah harus: (5 * 100.000 + 11% = 555.000) + (5 * 200.000 + 0% = 1.000.000) = 1.555.000
        $this->assertEquals(1555000.0, $po->fresh()->nilai_sah);
    }

    public function test_views_render_per_item_ppn_without_global_selector_and_mask_blind_roles(): void
    {
        $po = PurchaseOrder::create([
            'supplier_id'             => $this->supplier->id,
            'delivery_warehouse_id'   => $this->warehouse->id,
            'created_by'              => $this->adminPO->id,
            'status'                  => 'approved',
            'order_date'              => now()->toDateString(),
            'ppn_method'              => 'exclude',
            'ppn_rate'                => 11,
            'subtotal_amount'         => 4700000,
            'dpp_amount'              => 2300000,
            'ppn_amount'              => 253000,
            'non_ppn_subtotal_amount' => 2400000,
            'total_amount'            => 4953000,
        ]);

        PurchaseOrderItem::create([
            'purchase_order_id' => $po->id,
            'material_id'       => $this->materialA->id,
            'quantity'          => 23,
            'unit_price'        => 100000,
            'subtotal'          => 2300000,
            'is_ppn'            => true,
            'ppn_method'        => 'exclude',
            'ppn_rate'          => 11,
            'dpp_amount'        => 2300000,
            'ppn_amount'        => 253000,
            'total_price'       => 2553000,
        ]);

        PurchaseOrderItem::create([
            'purchase_order_id' => $po->id,
            'material_id'       => $this->materialC->id,
            'quantity'          => 12,
            'unit_price'        => 200000,
            'subtotal'          => 2400000,
            'is_ppn'            => false,
            'ppn_method'        => 'none',
            'ppn_rate'          => 0,
            'dpp_amount'        => 0,
            'ppn_amount'        => 0,
            'total_price'       => 2400000,
        ]);

        // Create view has per-item PPN column and summary WITHOUT global PPN radio settings
        $createView = $this->actingAs($this->adminPO)->get(route('purchase-orders.create'));
        $createView->assertStatus(200);
        $createView->assertSee('Pajak (PPN)');
        $createView->assertSee('Total DPP Barang yang Dikenakan PPN');
        $createView->assertSee('Total Barang yang Tidak Dikenakan PPN');
        $createView->assertDontSee('Pengaturan Pajak (PPN)');

        // Official Show view displays full per-item & summary breakdown
        $showOfficial = $this->actingAs($this->adminPO)->get(route('purchase-orders.show', $po));
        $showOfficial->assertStatus(200);
        $showOfficial->assertSee('Total Subtotal Seluruh Barang');
        $showOfficial->assertSee('Rp 4.700.000');
        $showOfficial->assertSee('Rp 2.300.000');
        $showOfficial->assertSee('Rp 253.000');
        $showOfficial->assertSee('Rp 2.400.000');
        $showOfficial->assertSee('Rp 4.953.000');

        // Official Print view displays mixed per-item breakdown
        $printOfficial = $this->actingAs($this->adminPO)->get(route('purchase-orders.print', $po));
        $printOfficial->assertStatus(200);
        $printOfficial->assertSee('TOTAL SUBTOTAL SELURUH BARANG');
        $printOfficial->assertSee('TOTAL DPP BARANG KENA PPN');
        $printOfficial->assertSee('TOTAL BARANG TIDAK KENA PPN');
        $printOfficial->assertSee('Rp 253.000');
        $printOfficial->assertSee('Rp 4.953.000');

        // Blind Print view masks all PPN & price figures
        $printBlind = $this->actingAs($this->adminPO)->get(route('purchase-orders.print', ['purchaseOrder' => $po, 'mode' => 'blind']));
        $printBlind->assertStatus(200);
        $printBlind->assertDontSee('Rp 253.000');
        $printBlind->assertDontSee('Rp 4.953.000');
        $printBlind->assertDontSee('TOTAL DPP BARANG KENA PPN');

        // Official Weekly report displays DPP & PPN
        $weeklyOfficial = $this->actingAs($this->adminPO)->get(route('purchase-orders.weekly-report', ['mode' => 'official']));
        $weeklyOfficial->assertStatus(200);
        $weeklyOfficial->assertSee('Rp 4.953.000');
        $weeklyOfficial->assertSee('Rp 253.000');
    }

    public function test_blind_role_sees_masked_weekly_report_prices(): void
    {
        $po = PurchaseOrder::create([
            'supplier_id'             => $this->supplier->id,
            'delivery_warehouse_id'   => $this->warehouse->id,
            'created_by'              => $this->adminPO->id,
            'status'                  => 'approved',
            'order_date'              => now()->toDateString(),
            'ppn_method'              => 'exclude',
            'ppn_rate'                => 11,
            'subtotal_amount'         => 1000000,
            'dpp_amount'              => 1000000,
            'ppn_amount'              => 110000,
            'non_ppn_subtotal_amount' => 0,
            'total_amount'            => 1110000,
        ]);

        PurchaseOrderItem::create([
            'purchase_order_id' => $po->id,
            'material_id'       => $this->materialA->id,
            'quantity'          => 10,
            'unit_price'        => 100000,
            'subtotal'          => 1000000,
            'is_ppn'            => true,
            'ppn_method'        => 'exclude',
            'ppn_rate'          => 11,
            'dpp_amount'        => 1000000,
            'ppn_amount'        => 110000,
            'total_price'       => 1110000,
        ]);

        $weeklyFieldBlind = $this->actingAs($this->fieldUser)->get(route('purchase-orders.weekly-report'));
        $weeklyFieldBlind->assertStatus(200);
        $weeklyFieldBlind->assertDontSee('Rp 1.110.000');
        $weeklyFieldBlind->assertDontSee('Rp 110.000');
    }
}
