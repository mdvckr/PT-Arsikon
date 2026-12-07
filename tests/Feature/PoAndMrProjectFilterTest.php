<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Material;
use App\Models\MaterialRequest;
use App\Models\MaterialRequestItem;
use App\Models\Project;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PoAndMrProjectFilterTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminPO;
    protected User $siteEngineerA;
    protected Project $projectA;
    protected Project $projectB;
    protected Warehouse $whA;
    protected Warehouse $whB;
    protected Supplier $supplier;
    protected Material $material;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);
        $this->seed(MasterDataSeeder::class);

        $this->adminPO = User::firstOrCreate(
            ['email' => 'admin.po.projfilter@example.com'],
            ['name' => 'Admin Pengadaan Filter', 'password' => bcrypt('password')]
        );
        $this->adminPO->syncRoles(['Admin Pengadaan']);

        $this->projectA = Project::create([
            'code' => 'PRJ-FLT-A',
            'name' => 'Proyek Pembangunan Gedung A',
            'status' => 'active',
        ]);

        $this->projectB = Project::create([
            'code' => 'PRJ-FLT-B',
            'name' => 'Proyek Jembatan Selatan B',
            'status' => 'active',
        ]);

        $this->whA = Warehouse::create([
            'name' => 'Gudang Proyek A',
            'code' => 'WH-FLT-A',
            'project_id' => $this->projectA->id,
            'is_central' => false,
            'is_active' => true,
        ]);

        $this->whB = Warehouse::create([
            'name' => 'Gudang Proyek B',
            'code' => 'WH-FLT-B',
            'project_id' => $this->projectB->id,
            'is_central' => false,
            'is_active' => true,
        ]);

        $this->siteEngineerA = User::firstOrCreate(
            ['email' => 'se.projfilter@example.com'],
            ['name' => 'Site Engineer A', 'password' => bcrypt('password')]
        );
        $this->siteEngineerA->syncRoles(['Site Engineer']);
        $this->siteEngineerA->warehouses()->sync([$this->whA->id]);

        $this->supplier = Supplier::create([
            'name' => 'PT Vendor Filter',
            'phone' => '081234567000',
        ]);

        $cat = Category::where('type', 'material')->first();
        $unit = Unit::first();

        $this->material = Material::create([
            'sku' => 'MAT-FLT-001',
            'name' => 'Semen Filter 50kg',
            'category_id' => $cat->id,
            'unit_id' => $unit->id,
        ]);
    }

    public function test_purchase_order_index_shows_project_filter_and_filters_accurately(): void
    {
        $poA = PurchaseOrder::create([
            'po_number'             => 'PO-FLT-PRJ-A',
            'supplier_id'           => $this->supplier->id,
            'delivery_warehouse_id' => $this->whA->id,
            'created_by'            => $this->adminPO->id,
            'status'                => 'sent',
            'order_date'            => now()->toDateString(),
            'total_amount'          => 1000000,
        ]);

        PurchaseOrderItem::create([
            'purchase_order_id' => $poA->id,
            'material_id'       => $this->material->id,
            'quantity'          => 10,
            'unit_price'        => 100000,
            'subtotal'          => 1000000,
        ]);

        $poB = PurchaseOrder::create([
            'po_number'             => 'PO-FLT-PRJ-B',
            'supplier_id'           => $this->supplier->id,
            'delivery_warehouse_id' => $this->whB->id,
            'created_by'            => $this->adminPO->id,
            'status'                => 'sent',
            'order_date'            => now()->toDateString(),
            'total_amount'          => 2000000,
        ]);

        PurchaseOrderItem::create([
            'purchase_order_id' => $poB->id,
            'material_id'       => $this->material->id,
            'quantity'          => 20,
            'unit_price'        => 100000,
            'subtotal'          => 2000000,
        ]);

        // Tanpa filter: tampil semua
        $allResp = $this->actingAs($this->adminPO)->get(route('purchase-orders.index'));
        $allResp->assertStatus(200);
        $allResp->assertSee('Semua Proyek');
        $allResp->assertSee('Proyek Pembangunan Gedung A');
        $allResp->assertSee('Proyek Jembatan Selatan B');
        $allResp->assertSee('PO-FLT-PRJ-A');
        $allResp->assertSee('PO-FLT-PRJ-B');

        // Filter Proyek A: hanya tampil PO-FLT-PRJ-A
        $filterA = $this->actingAs($this->adminPO)->get(route('purchase-orders.index', ['project_id' => $this->projectA->id]));
        $filterA->assertStatus(200);
        $filterA->assertSee('PO-FLT-PRJ-A');
        $filterA->assertDontSee('PO-FLT-PRJ-B');
    }

    public function test_material_request_index_shows_project_filter_for_non_owner_and_filters_accurately(): void
    {
        $mrA = MaterialRequest::create([
            'request_number'       => 'REQ-FLT-PRJ-A',
            'from_warehouse_id'    => null,
            'to_warehouse_id'      => $this->whA->id,
            'requested_by_user_id' => $this->adminPO->id,
            'status'               => 'approved',
        ]);

        MaterialRequestItem::create([
            'material_request_id' => $mrA->id,
            'material_id'         => $this->material->id,
            'qty_requested'       => 5,
            'qty_approved'        => 5,
            'fulfillment'         => 'purchase',
        ]);

        $mrB = MaterialRequest::create([
            'request_number'       => 'REQ-FLT-PRJ-B',
            'from_warehouse_id'    => null,
            'to_warehouse_id'      => $this->whB->id,
            'requested_by_user_id' => $this->adminPO->id,
            'status'               => 'approved',
        ]);

        MaterialRequestItem::create([
            'material_request_id' => $mrB->id,
            'material_id'         => $this->material->id,
            'qty_requested'       => 8,
            'qty_approved'        => 8,
            'fulfillment'         => 'purchase',
        ]);

        // Admin Pengadaan (bukan Owner) wajib melihat dropdown filter Proyek
        $allResp = $this->actingAs($this->adminPO)->get(route('material-requests.index'));
        $allResp->assertStatus(200);
        $allResp->assertSee('Semua Proyek');
        $allResp->assertSee('Proyek Pembangunan Gedung A');
        $allResp->assertSee('REQ-FLT-PRJ-A');
        $allResp->assertSee('REQ-FLT-PRJ-B');

        // Filter Proyek B: hanya tampil REQ-FLT-PRJ-B
        $filterB = $this->actingAs($this->adminPO)->get(route('material-requests.index', ['project_id' => $this->projectB->id]));
        $filterB->assertStatus(200);
        $filterB->assertSee('REQ-FLT-PRJ-B');
        $filterB->assertDontSee('REQ-FLT-PRJ-A');
    }

    public function test_site_engineer_sees_scoped_project_filter_on_material_requests_index(): void
    {
        $mrA = MaterialRequest::create([
            'request_number'       => 'REQ-FLT-SE-A',
            'from_warehouse_id'    => null,
            'to_warehouse_id'      => $this->whA->id,
            'requested_by_user_id' => $this->siteEngineerA->id,
            'status'               => 'approved',
        ]);

        MaterialRequestItem::create([
            'material_request_id' => $mrA->id,
            'material_id'         => $this->material->id,
            'qty_requested'       => 5,
            'qty_approved'        => 5,
            'fulfillment'         => 'purchase',
        ]);

        $mrB = MaterialRequest::create([
            'request_number'       => 'REQ-FLT-SE-B',
            'from_warehouse_id'    => null,
            'to_warehouse_id'      => $this->whB->id,
            'requested_by_user_id' => $this->adminPO->id,
            'status'               => 'approved',
        ]);

        MaterialRequestItem::create([
            'material_request_id' => $mrB->id,
            'material_id'         => $this->material->id,
            'qty_requested'       => 8,
            'qty_approved'        => 8,
            'fulfillment'         => 'purchase',
        ]);

        // Site Engineer hanya melihat proyek yang berada di gudang aksesnya
        $seResp = $this->actingAs($this->siteEngineerA)->get(route('material-requests.index'));
        $seResp->assertStatus(200);
        $seResp->assertSee('Semua Proyek');
        $seResp->assertSee('Proyek Pembangunan Gedung A');
        $seResp->assertSee('REQ-FLT-SE-A');
        $seResp->assertDontSee('REQ-FLT-SE-B');
    }

    public function test_material_request_weekly_report_displays_single_project_name_when_only_one_project_present(): void
    {
        $mrA = MaterialRequest::create([
            'request_number'       => 'REQ-WK-PRJ-A',
            'from_warehouse_id'    => null,
            'to_warehouse_id'      => $this->whA->id,
            'requested_by_user_id' => $this->adminPO->id,
            'status'               => 'approved',
        ]);

        MaterialRequestItem::create([
            'material_request_id' => $mrA->id,
            'material_id'         => $this->material->id,
            'qty_requested'       => 12,
            'qty_approved'        => 12,
            'fulfillment'         => 'purchase',
        ]);

        // Hanya 1 proyek pada data minggu ini -> tampil nama proyeknya, bukan "Semua Proyek"
        $singleResp = $this->actingAs($this->adminPO)->get(route('material-requests.weekly-report'));
        $singleResp->assertStatus(200);
        $singleResp->assertSee('REQ-WK-PRJ-A');
        $singleResp->assertSeeInOrder(['Proyek:', 'Proyek Pembangunan Gedung A']);

        // Tambah data dari Proyek B -> tanpa filter menampilkan kedua proyek (Semua Proyek)
        $mrB = MaterialRequest::create([
            'request_number'       => 'REQ-WK-PRJ-B',
            'from_warehouse_id'    => null,
            'to_warehouse_id'      => $this->whB->id,
            'requested_by_user_id' => $this->adminPO->id,
            'status'               => 'approved',
        ]);

        MaterialRequestItem::create([
            'material_request_id' => $mrB->id,
            'material_id'         => $this->material->id,
            'qty_requested'       => 6,
            'qty_approved'        => 6,
            'fulfillment'         => 'purchase',
        ]);

        $multiResp = $this->actingAs($this->adminPO)->get(route('material-requests.weekly-report'));
        $multiResp->assertStatus(200);
        $multiResp->assertSee('REQ-WK-PRJ-A');
        $multiResp->assertSee('REQ-WK-PRJ-B');
        $multiResp->assertSeeInOrder(['Proyek:', 'Semua Proyek']);

        // Dengan filter project_id Proyek B -> tampil Proyek Jembatan Selatan B saja
        $filteredResp = $this->actingAs($this->adminPO)->get(route('material-requests.weekly-report', ['project_id' => $this->projectB->id]));
        $filteredResp->assertStatus(200);
        $filteredResp->assertSee('REQ-WK-PRJ-B');
        $filteredResp->assertDontSee('REQ-WK-PRJ-A');
        $filteredResp->assertSeeInOrder(['Proyek:', 'Proyek Jembatan Selatan B']);
    }
}
