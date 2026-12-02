<?php

namespace Tests\Feature;

use App\Models\Material;
use App\Models\Project;
use App\Models\PurchaseReceipt;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PurchaseReceiptAdminProyekTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminProyek;
    protected User $siteEngineer;
    protected Warehouse $projectWarehouse;
    protected Project $project;
    protected Material $material;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RoleAndPermissionSeeder::class);
        $this->seed(\Database\Seeders\MasterDataSeeder::class);

        $this->adminProyek = User::where('email', 'admin.proyek1@arsikon.co.id')->first()
            ?? User::factory()->create(['email' => 'admin.proyek1@arsikon.co.id']);
        $this->adminProyek->syncRoles(['Admin Logistik Proyek']);

        $this->siteEngineer = User::where('email', 'engineer.prj1@arsikon.co.id')->first()
            ?? User::factory()->create(['email' => 'engineer.prj1@arsikon.co.id']);
        $this->siteEngineer->syncRoles(['Site Engineer']);

        $this->projectWarehouse = Warehouse::where('is_central', false)->first()
            ?? Warehouse::create(['name' => 'Gudang Uji', 'code' => 'WH-TEST', 'type' => 'project', 'is_central' => false]);
        $this->project = Project::firstOrCreate(['code' => 'PRJ-TEST'], ['name' => 'Proyek Uji Coba', 'status' => 'active']);
        $this->material = Material::first() ?? Material::create([
            'sku' => 'TEST-MAT-PR',
            'name' => 'Batu Split Uji',
            'category_id' => \App\Models\Category::first()->id,
            'unit_id' => \App\Models\Unit::first()->id,
        ]);
    }

    public function test_admin_gudang_proyek_cannot_access_purchase_receipts(): void
    {
        $responseIndex = $this->actingAs($this->adminProyek)->get(route('purchase-receipts.index'));
        $responseIndex->assertForbidden();

        $responseCreate = $this->actingAs($this->adminProyek)->get(route('purchase-receipts.create'));
        $responseCreate->assertForbidden();
    }

    public function test_site_engineer_cannot_access_purchase_receipts(): void
    {
        $responseIndex = $this->actingAs($this->siteEngineer)->get(route('purchase-receipts.index'));
        $responseIndex->assertForbidden();

        $responseCreate = $this->actingAs($this->siteEngineer)->get(route('purchase-receipts.create'));
        $responseCreate->assertForbidden();
    }

    public function test_admin_pengadaan_proyek_deducts_operational_balance_when_creating_receipt_from_project_cash(): void
    {
        $poProyek = User::where('email', 'po.proyek@arsikon.co.id')->firstOrFail();
        $project = $poProyek->warehouses()->whereNotNull('project_id')->firstOrFail()->project;
        $project->update(['operational_balance' => 5000000]);

        $createResponse = $this->actingAs($poProyek)->get(route('purchase-receipts.create'));
        $createResponse->assertOk();
        $createResponse->assertSee('value="piutang"', false);
        $createResponse->assertDontSee('value="personal_advance"', false);
        $createResponse->assertSee(':disabled="paymentSource !== \'piutang\'"', false);

        $response = $this->actingAs($poProyek)->post(route('purchase-receipts.store'), [
            'project_id'     => $project->id,
            'supplier_name'  => 'Toko Bangunan Maju',
            'receipt_date'   => now()->toDateString(),
            'receipt_number' => 'NOTA-PRJ-001',
            'payment_source' => 'project_cash',
            'paid_by_name'   => $poProyek->name,
            'items' => [
                [
                    'item_type'  => 'Material',
                    'item_name'  => 'Semen Gresik',
                    'unit_name'  => 'Sak',
                    'quantity'   => 10,
                    'unit_price' => 65000,
                ],
            ],
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $project->refresh();
        $this->assertEquals(4350000.00, (float) $project->operational_balance);

        $receipt = PurchaseReceipt::where('receipt_number', 'NOTA-PRJ-001')->firstOrFail();
        $this->assertEquals('paid', $receipt->payment_status);
        $this->assertEquals('project_cash', $receipt->payment_source);
        $this->assertNull($receipt->paid_by_name);
        $this->assertFalse($receipt->is_talangan);
    }

    public function test_admin_pengadaan_proyek_can_record_and_settle_piutang_via_project_cash_or_central_payment(): void
    {
        $poProyek = User::where('email', 'po.proyek@arsikon.co.id')->firstOrFail();
        $project = $poProyek->warehouses()->whereNotNull('project_id')->firstOrFail()->project;
        $project->update(['operational_balance' => 1000000]);

        $dueDate = now()->addDays(7)->toDateString();

        // 1. Catat nota baru dengan metode Piutang -> saldo kas proyek tidak terpotong
        $respCreate = $this->actingAs($poProyek)->post(route('purchase-receipts.store'), [
            'project_id'     => $project->id,
            'supplier_name'  => 'TB Tempo Jaya',
            'receipt_date'   => now()->toDateString(),
            'due_date'       => $dueDate,
            'receipt_number' => 'NOTA-PIUTANG-01',
            'payment_source' => 'piutang',
            'items' => [
                [
                    'item_type'  => 'Material',
                    'item_name'  => 'Besi 12mm',
                    'unit_name'  => 'Batang',
                    'quantity'   => 10,
                    'unit_price' => 120000, // Rp 1.200.000
                ],
            ],
        ]);
        $respCreate->assertRedirect();
        $respCreate->assertSessionHas('success');

        $project->refresh();
        $this->assertEquals(1000000.00, (float) $project->operational_balance);

        $receipt = PurchaseReceipt::where('receipt_number', 'NOTA-PIUTANG-01')->firstOrFail();
        $this->assertEquals('piutang', $receipt->payment_status);
        $this->assertEquals('piutang', $receipt->payment_source);
        $this->assertEquals($dueDate, $receipt->due_date->toDateString());
        $this->assertEquals(0, \App\Models\ProjectBalanceLog::where('project_id', $project->id)->count());

        // 2. Coba lunasi via Kas Proyek saat saldo kurang (1.000.000 < 1.200.000) -> gagal tanpa minus
        $respInsufficient = $this->actingAs($poProyek)->post(route('purchase-receipts.settle-piutang', $receipt), [
            'settlement_source' => 'project_cash',
        ]);
        $respInsufficient->assertSessionHas('error');
        $receipt->refresh();
        $project->refresh();
        $this->assertEquals('piutang', $receipt->payment_status);
        $this->assertEquals(1000000.00, (float) $project->operational_balance);

        // 3. Top-up saldo lalu lunasi via Kas Proyek -> memotong saldo dan ubah status menjadi paid
        $project->update(['operational_balance' => 2000000]);
        $respSettleCash = $this->actingAs($poProyek)->post(route('purchase-receipts.settle-piutang', $receipt), [
            'settlement_source' => 'project_cash',
        ]);
        $respSettleCash->assertSessionHas('success');
        $receipt->refresh();
        $project->refresh();
        $this->assertEquals('paid', $receipt->payment_status);
        $this->assertEquals('project_cash', $receipt->settlement_source);
        $this->assertEquals(800000.00, (float) $project->operational_balance);
        $this->assertEquals(1, \App\Models\ProjectBalanceLog::where('project_id', $project->id)->where('type', 'payment_deduction')->count());

        // 4. Catat nota piutang ke-2 lalu lunasi via Pusat -> kas proyek tetap utuh, hapus juga tidak refund fiktif
        $this->actingAs($poProyek)->post(route('purchase-receipts.store'), [
            'project_id'     => $project->id,
            'supplier_name'  => 'TB Pusat Bayar',
            'receipt_date'   => now()->toDateString(),
            'receipt_number' => 'NOTA-PIUTANG-02',
            'payment_source' => 'piutang',
            'items' => [
                [
                    'item_type'  => 'Material',
                    'item_name'  => 'Cat Tembok',
                    'unit_name'  => 'Kaleng',
                    'quantity'   => 2,
                    'unit_price' => 250000,
                ],
            ],
        ]);
        $receipt2 = PurchaseReceipt::where('receipt_number', 'NOTA-PIUTANG-02')->firstOrFail();

        $respSettleCentral = $this->actingAs($poProyek)->post(route('purchase-receipts.settle-piutang', $receipt2), [
            'settlement_source' => 'central_payment',
        ]);
        $respSettleCentral->assertSessionHas('success');
        $receipt2->refresh();
        $project->refresh();
        $this->assertEquals('paid', $receipt2->payment_status);
        $this->assertEquals('central_payment', $receipt2->settlement_source);
        $this->assertEquals(800000.00, (float) $project->operational_balance);

        // Hapus receipt2 (dilunasi pusat) tidak melakukan refund fiktif
        $this->actingAs($poProyek)->delete(route('purchase-receipts.destroy', $receipt2));
        $project->refresh();
        $this->assertEquals(800000.00, (float) $project->operational_balance);
    }

    public function test_deleting_unpaid_piutang_receipt_does_not_refund_project_balance(): void
    {
        $poProyek = User::where('email', 'po.proyek@arsikon.co.id')->firstOrFail();
        $project = $poProyek->warehouses()->whereNotNull('project_id')->firstOrFail()->project;
        $project->update(['operational_balance' => 1500000]);

        $this->actingAs($poProyek)->post(route('purchase-receipts.store'), [
            'project_id'     => $project->id,
            'supplier_name'  => 'TB Hapus Piutang',
            'receipt_date'   => now()->toDateString(),
            'receipt_number' => 'NOTA-PIUTANG-DEL',
            'payment_source' => 'piutang',
            'items' => [
                [
                    'item_type'  => 'Material',
                    'item_name'  => 'Paku',
                    'unit_name'  => 'Kg',
                    'quantity'   => 5,
                    'unit_price' => 20000,
                ],
            ],
        ]);

        $receipt = PurchaseReceipt::where('receipt_number', 'NOTA-PIUTANG-DEL')->firstOrFail();
        $this->assertEquals('piutang', $receipt->payment_status);

        $this->actingAs($poProyek)->delete(route('purchase-receipts.destroy', $receipt));
        $project->refresh();
        $this->assertEquals(1500000.00, (float) $project->operational_balance);
    }
}
