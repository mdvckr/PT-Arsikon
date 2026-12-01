<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\ProjectBalanceLog;
use App\Models\ProjectBalanceRequest;
use App\Models\PurchaseOrder;
use App\Models\PurchaseReceipt;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Warehouse;
use App\Support\RolePermissionDefinitions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class MasterPlanRevisionTest extends TestCase
{
    use RefreshDatabase;

    protected User $poPusat;
    protected User $poProyek;
    protected User $poProyekOther;
    protected Project $projectA;
    protected Project $projectB;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (RolePermissionDefinitions::permissions() as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        }

        $rolePusat = Role::firstOrCreate(['name' => 'Admin Pengadaan', 'guard_name' => 'web']);
        $rolePusat->syncPermissions(RolePermissionDefinitions::rolePermissions('Admin Pengadaan'));

        $roleProyek = Role::firstOrCreate(['name' => 'Admin Pengadaan Proyek', 'guard_name' => 'web']);
        $roleProyek->syncPermissions(RolePermissionDefinitions::rolePermissions('Admin Pengadaan Proyek'));

        $this->projectA = Project::create([
            'code' => 'PRJ-A',
            'name' => 'Proyek Gedung A',
            'status' => 'active',
            'operational_balance' => 100000,
        ]);
        $this->projectB = Project::create([
            'code' => 'PRJ-B',
            'name' => 'Proyek Gedung B',
            'status' => 'active',
            'operational_balance' => 500000,
        ]);

        $whA = Warehouse::create([
            'code' => 'W-PRJ-A',
            'name' => 'Gudang Proyek A',
            'project_id' => $this->projectA->id,
            'type' => 'project',
            'is_central' => false,
        ]);
        $whB = Warehouse::create([
            'code' => 'W-PRJ-B',
            'name' => 'Gudang Proyek B',
            'project_id' => $this->projectB->id,
            'type' => 'project',
            'is_central' => false,
        ]);

        $this->poPusat = User::factory()->create(['name' => 'Admin Pengadaan Pusat']);
        $this->poPusat->assignRole($rolePusat);

        $this->poProyek = User::factory()->create(['name' => 'Admin Pengadaan Proyek A']);
        $this->poProyek->assignRole($roleProyek);
        $this->poProyek->warehouses()->sync([$whA->id]);

        $this->poProyekOther = User::factory()->create(['name' => 'Admin Pengadaan Proyek B']);
        $this->poProyekOther->assignRole($roleProyek);
        $this->poProyekOther->warehouses()->sync([$whB->id]);
    }

    public function test_po_pusat_print_shows_pengajuan_pembayaran_and_direktur_signature(): void
    {
        $supplier = Supplier::create(['name' => 'PT Semen Nusantara', 'code' => 'SUP-1']);
        $po = PurchaseOrder::create([
            'po_number' => 'PO-202612-0001',
            'supplier_id' => $supplier->id,
            'created_by' => $this->poPusat->id,
            'order_date' => now()->toDateString(),
            'status' => 'approved',
            'total_amount' => 5000000,
        ]);

        $response = $this->actingAs($this->poPusat)->get(route('purchase-orders.print', $po));

        $response->assertStatus(200);
        $response->assertSee('PENGAJUAN');
        $response->assertSee('PEMBAYARAN');
        $response->assertSee('DIREKTUR');
        $response->assertDontSee('>Direksi<');
    }

    public function test_insufficient_balance_receipt_saved_as_waiting_balance_without_negative_balance(): void
    {
        Storage::fake('private');

        // Saldo Proyek A = Rp 100.000, Nota = Rp 250.000 (kurang Rp 150.000)
        $response = $this->actingAs($this->poProyek)->post(route('purchase-receipts.store'), [
            'project_id' => $this->projectA->id,
            'supplier_name' => 'Toko Besi Jaya',
            'receipt_date' => now()->toDateString(),
            'receipt_number' => 'NOTA-WAIT-001',
            'payment_source' => 'project_cash',
            'image' => UploadedFile::fake()->image('nota.jpg'),
            'items' => [
                [
                    'item_type' => 'Material',
                    'item_name' => 'Besi Beton 10mm',
                    'unit_name' => 'Batang',
                    'quantity' => 5,
                    'unit_price' => 50000,
                ],
            ],
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('warning');

        $receipt = PurchaseReceipt::where('receipt_number', 'NOTA-WAIT-001')->firstOrFail();
        $this->assertEquals('waiting_balance', $receipt->payment_status);
        $this->assertEquals(250000.00, (float) $receipt->total_amount);
        $this->assertEquals(150000.00, (float) $receipt->balance_shortage);
        $this->assertNull($receipt->processed_at);

        // Saldo proyek TIDAK BOLEH negatif atau terpotong
        $this->projectA->refresh();
        $this->assertEquals(100000.00, (float) $this->projectA->operational_balance);
        $this->assertEquals(0, ProjectBalanceLog::where('project_id', $this->projectA->id)->count());

        // Detail halaman menampilkan status MENUNGGU SALDO dan kekurangan saldo
        $showResp = $this->actingAs($this->poProyek)->get(route('purchase-receipts.show', $receipt));
        $showResp->assertStatus(200);
        $showResp->assertSee('MENUNGGU SALDO');
        $showResp->assertSee('150.000');

        // Laporan mingguan TIDAK menghitung nota waiting_balance sebagai pengeluaran final
        $weeklyResp = $this->actingAs($this->poProyek)->get(route('purchase-receipts.weekly-report', ['project_id' => $this->projectA->id]));
        $weeklyResp->assertStatus(200);
        $weeklyResp->assertDontSee('NOTA-WAIT-001');
    }

    public function test_waiting_balance_receipt_settled_once_after_balance_request_approved_with_proof(): void
    {
        Storage::fake('private');

        // 1. Catat nota Rp 250.000 saat saldo Rp 100.000 -> waiting_balance
        $this->actingAs($this->poProyek)->post(route('purchase-receipts.store'), [
            'project_id' => $this->projectA->id,
            'supplier_name' => 'Toko Semen',
            'receipt_date' => now()->toDateString(),
            'receipt_number' => 'NOTA-WAIT-002',
            'payment_source' => 'project_cash',
            'image' => UploadedFile::fake()->image('nota2.jpg'),
            'items' => [
                [
                    'item_type' => 'Material',
                    'item_name' => 'Semen 50kg',
                    'unit_name' => 'Sak',
                    'quantity' => 5,
                    'unit_price' => 50000,
                ],
            ],
        ]);
        $receipt = PurchaseReceipt::where('receipt_number', 'NOTA-WAIT-002')->firstOrFail();
        $this->assertEquals('waiting_balance', $receipt->payment_status);

        // 2. Pengajuan Kas Lapangan sebesar Rp 300.000
        $balanceReq = ProjectBalanceRequest::create([
            'request_number' => 'PKL-202612-0099',
            'request_date' => now()->toDateString(),
            'project_id' => $this->projectA->id,
            'requested_by' => $this->poProyek->id,
            'amount' => 300000,
            'purpose' => 'Topup kas proyek',
            'urgency' => 'normal',
            'status' => 'pending',
        ]);

        // 3. Approval TANPA bukti transfer harus ditolak validasi
        $failApprove = $this->actingAs($this->poPusat)
            ->post(route('payments.approveBalanceRequest', $balanceReq), [
                'reference_number' => 'TRF-001',
            ]);
        $failApprove->assertSessionHasErrors('proof_file');
        $balanceReq->refresh();
        $this->assertEquals('pending', $balanceReq->status);

        // 4. Approval DENGAN bukti transfer berhasil, saldo naik jadi 400k, nota 250k otomatis diproses -> sisa 150k
        $okApprove = $this->actingAs($this->poPusat)
            ->post(route('payments.approveBalanceRequest', $balanceReq), [
                'reference_number' => 'TRF-001',
                'proof_file' => UploadedFile::fake()->image('bukti_tf.png'),
            ]);
        $okApprove->assertSessionHasNoErrors();
        $okApprove->assertRedirect();

        $balanceReq->refresh();
        $this->assertEquals('approved', $balanceReq->status);
        $this->assertNotNull($balanceReq->transfer_proof_path);
        $this->assertEquals($this->poPusat->id, $balanceReq->transfer_proof_uploaded_by);
        Storage::disk('private')->assertExists($balanceReq->transfer_proof_path);

        $receipt->refresh();
        $this->assertEquals('paid', $receipt->payment_status);
        $this->assertEquals(0.0, (float) $receipt->balance_shortage);
        $this->assertNotNull($receipt->processed_at);

        // Saldo akhir = 100.000 + 300.000 - 250.000 = 150.000
        $this->projectA->refresh();
        $this->assertEquals(150000.00, (float) $this->projectA->operational_balance);

        // 5. Pastikan memanggil processWaitingBalance ulang TIDAK memotong saldo dua kali
        $doubleResp = $this->actingAs($this->poProyek)->post(route('purchase-receipts.process-balance', $receipt));
        $doubleResp->assertSessionHas('error');
        $this->projectA->refresh();
        $this->assertEquals(150000.00, (float) $this->projectA->operational_balance);

        // 6. Admin Pengadaan Proyek A & Pengaju dapat melihat & mengunduh bukti transfer
        $showProyek = $this->actingAs($this->poProyek)->get(route('project-balance-requests.show', $balanceReq));
        $showProyek->assertStatus(200);
        $showProyek->assertSee('Bukti Transfer / Pembayaran Pengadaan Pusat');

        $proofResp = $this->actingAs($this->poProyek)->get(route('project-balance-requests.proof', $balanceReq));
        $proofResp->assertStatus(200);

        // 7. Admin Pengadaan Proyek B tidak boleh mengakses bukti transfer Proyek A (403)
        $forbiddenResp = $this->actingAs($this->poProyekOther)->get(route('project-balance-requests.proof', $balanceReq));
        $forbiddenResp->assertStatus(403);

        // 8. Cetak Pengajuan Kas: Admin Pengadaan Pusat -> PENGAJUAN PEMBAYARAN + DIREKTUR; Admin Pengadaan Proyek -> PENGAJUAN KAS LAPANGAN
        $printPusat = $this->actingAs($this->poPusat)->get(route('payments.balance-requests.print', $balanceReq));
        $printPusat->assertStatus(200);
        $printPusat->assertSee('PENGAJUAN PEMBAYARAN');
        $printPusat->assertSee('Admin Pengadaan Pusat');
        $printPusat->assertSee('DIREKTUR');
        $printPusat->assertDontSee('Site Engineer / Site Manager');

        $printProyek = $this->actingAs($this->poProyek)->get(route('project-balance-requests.print', $balanceReq));
        $printProyek->assertStatus(200);
        $printProyek->assertSee('PENGAJUAN KAS LAPANGAN');
        $printProyek->assertSee('Admin Pengadaan');

        // 9. Notifikasi pengajuan baru ke Admin Pengadaan Pusat & notifikasi persetujuan ke Pengaju
        $this->actingAs($this->poProyek)->post(route('project-balance-requests.store'), [
            'project_id' => $this->projectA->id,
            'purpose' => 'Kebutuhan mendadak',
            'urgency' => 'urgent',
            'items' => [
                ['item_name' => 'Kabel', 'quantity' => 2, 'unit' => 'Roll', 'price' => 100000],
            ],
        ])->assertRedirect();

        $this->assertGreaterThan(0, $this->poPusat->notifications()->count());
        $this->assertGreaterThan(0, $this->poProyek->notifications()->count());
    }
}
