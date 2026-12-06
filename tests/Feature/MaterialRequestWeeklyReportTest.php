<?php

namespace Tests\Feature;

use App\Models\MaterialRequest;
use App\Models\MaterialRequestItem;
use App\Models\Project;
use App\Models\User;
use App\Models\Warehouse;
use Carbon\Carbon;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MaterialRequestWeeklyReportTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminPusat;
    protected User $siteEngineer;
    protected Warehouse $projectWh;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);

        $this->adminPusat = User::factory()->create(['name' => 'Admin Pusat Weekly']);
        $this->adminPusat->assignRole('Admin Pusat');

        $this->siteEngineer = User::factory()->create(['name' => 'Site Engineer Weekly']);
        $this->siteEngineer->assignRole('Site Engineer');

        $project = Project::create([
            'name' => 'Proyek Gedung Mingguan',
            'code' => 'PRJ-W-01',
            'location' => 'Sleman',
            'status' => 'active',
        ]);

        $this->projectWh = Warehouse::create([
            'name' => 'Gudang Proyek Mingguan',
            'code' => 'WH-W-01',
            'project_id' => $project->id,
            'is_central' => false,
            'is_active' => true,
        ]);

        $this->siteEngineer->warehouses()->sync([$this->projectWh->id]);
    }

    public function test_po_lapangan_index_shows_weekly_grouping_and_controls(): void
    {
        $now = Carbon::now('Asia/Jakarta');
        $mr = MaterialRequest::create([
            'request_number' => 'REQ-WEEK-001',
            'to_warehouse_id' => $this->projectWh->id,
            'requested_by_user_id' => $this->siteEngineer->id,
            'status' => 'submitted',
        ]);

        MaterialRequestItem::create([
            'material_request_id' => $mr->id,
            'item_type' => 'material',
            'custom_item_name' => 'Triplek 9mm',
            'custom_item_unit' => 'pcs',
            'specification' => '9mm Meranti',
            'qty_requested' => 10,
        ]);

        $response = $this->actingAs($this->adminPusat)->get(route('material-requests.index'));

        $response->assertOk();
        $response->assertSee('Daftar PO Lapangan per Tanggal');
        $response->assertSee('Cetak PO Lapangan Minggu Ini');
        $response->assertSee('Export Excel');
        $response->assertSee('Hari Ini');
        $response->assertSee('REQ-WEEK-001');
        $response->assertSee('Triplek 9mm');
    }

    public function test_po_lapangan_weekly_report_filters_current_week_and_exports(): void
    {
        $now = Carbon::now('Asia/Jakarta');
        $mon = $now->copy()->startOfWeek(Carbon::MONDAY);

        $mrInWeek = MaterialRequest::create([
            'request_number' => 'REQ-INWEEK-01',
            'to_warehouse_id' => $this->projectWh->id,
            'requested_by_user_id' => $this->siteEngineer->id,
            'status' => 'approved',
        ]);
        $mrInWeek->forceFill(['created_at' => $mon->copy()->addDay()])->save();

        MaterialRequestItem::create([
            'material_request_id' => $mrInWeek->id,
            'item_type' => 'material',
            'custom_item_name' => 'Besi 10mm',
            'custom_item_unit' => 'btg',
            'specification' => 'SNI Polos',
            'qty_requested' => 25,
        ]);

        $mrOldWeek = MaterialRequest::create([
            'request_number' => 'REQ-OLDWEEK-99',
            'to_warehouse_id' => $this->projectWh->id,
            'requested_by_user_id' => $this->siteEngineer->id,
            'status' => 'approved',
        ]);
        $mrOldWeek->forceFill(['created_at' => $mon->copy()->subWeeks(3)])->save();

        $res = $this->actingAs($this->adminPusat)->get(route('material-requests.weekly-report'));
        $res->assertOk();
        $res->assertSee('REKAPITULASI PO LAPANGAN MINGGUAN');
        $res->assertSee('REQ-INWEEK-01');
        $res->assertSee('Besi 10mm');
        $res->assertDontSee('REQ-OLDWEEK-99');

        $resExcel = $this->actingAs($this->adminPusat)->get(route('material-requests.export-weekly-excel', [
            'scope' => 'month',
            'date' => $now->format('Y-m-d'),
        ]));
        $resExcel->assertOk();
        $this->assertStringContainsString('.xlsx', (string) $resExcel->headers->get('content-disposition'));

        $resPdf = $this->actingAs($this->adminPusat)->get(route('material-requests.weekly-report', [
            'format' => 'pdf',
        ]));
        $resPdf->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $resPdf->headers->get('content-type'));
    }
}
