<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\User;
use App\Models\Warehouse;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserProjectFilterTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleAndPermissionSeeder::class);
        $this->seed(MasterDataSeeder::class);

        $this->admin = User::where('email', 'admin.pusat@arsikon.co.id')->firstOrFail();
        $this->admin->forceFill(['email_verified_at' => now()])->save();
    }

    protected function tableBody(string $content): string
    {
        preg_match('/<tbody>(.*?)<\/tbody>/s', $content, $matches);

        return $matches[1] ?? '';
    }

    protected function pillHref(string $content, string $label): ?string
    {
        preg_match_all('/<a\s+href="([^"]+)"[^>]*>(.*?)<\/a>/s', $content, $matches, PREG_SET_ORDER);

        foreach ($matches as $match) {
            if (str_contains($match[2], $label)) {
                return $match[1];
            }
        }

        return null;
    }

    public function test_all_tab_is_default_and_shows_all_users_with_pill_counts(): void
    {
        $response = $this->actingAs($this->admin)->get(route('users.index'));

        $response->assertOk();
        $response->assertSee('Semua Pengguna');
        $response->assertSee('Multi-Gudang');
        $response->assertSee('Gudang Pusat');
        $response->assertSee('Proyek Pembangunan Gedung A');

        $rows = $this->tableBody($response->getContent());
        $this->assertStringContainsString('Owner Perusahaan', $rows);
        $this->assertStringContainsString('Admin Logistik Pusat', $rows);
        $this->assertStringContainsString('Site Engineer FK Teknik', $rows);

        $totalUsers = User::count();
        $this->assertMatchesRegularExpression('/Semua Pengguna.*?>\s*' . $totalUsers . '\s*</s', $response->getContent());
    }

    public function test_project_tab_filters_users_by_warehouse_assignment(): void
    {
        $response = $this->actingAs($this->admin)->get(route('users.index', ['project' => 'PRJ-001']));

        $response->assertOk();

        $rows = $this->tableBody($response->getContent());
        $this->assertStringContainsString('Site Engineer FK Teknik', $rows);
        $this->assertStringContainsString('Site Manager FK Teknik', $rows);
        $this->assertStringContainsString('Owner Perusahaan', $rows);
        $this->assertStringNotContainsString('Admin Logistik Pusat', $rows);
        $this->assertStringNotContainsString('Gudang Proyek Gedung B', $rows);
    }

    public function test_gudang_pusat_tab_returns_users_assigned_to_central_warehouse(): void
    {
        $response = $this->actingAs($this->admin)->get(route('users.index', ['project' => 'gudang-pusat']));

        $response->assertOk();

        $rows = $this->tableBody($response->getContent());
        $this->assertStringContainsString('Admin Logistik Pusat', $rows);
        $this->assertStringContainsString('Admin Pengadaan Pusat', $rows);
        $this->assertStringContainsString('Owner Perusahaan', $rows);
        $this->assertStringNotContainsString('Site Engineer FK Teknik', $rows);
        $this->assertStringNotContainsString('Site Manager FK Teknik', $rows);
    }

    public function test_multi_gudang_tab_returns_users_with_more_than_one_warehouse(): void
    {
        $response = $this->actingAs($this->admin)->get(route('users.index', ['project' => 'multi-gudang']));

        $response->assertOk();

        $rows = $this->tableBody($response->getContent());
        $this->assertStringContainsString('Owner Perusahaan', $rows);
        $this->assertStringContainsString('Admin Pusat', $rows);
        $this->assertStringNotContainsString('Site Engineer FK Teknik', $rows);
        $this->assertStringNotContainsString('Admin Logistik Pusat', $rows);
    }

    public function test_project_filter_combines_with_role_and_search(): void
    {
        $response = $this->actingAs($this->admin)->get(route('users.index', [
            'project' => 'PRJ-001',
            'role' => 'Site Engineer',
            'search' => 'Site',
        ]));

        $response->assertOk();

        $rows = $this->tableBody($response->getContent());
        $this->assertStringContainsString('Site Engineer FK Teknik', $rows);
        $this->assertStringNotContainsString('Site Manager FK Teknik', $rows);
        $this->assertStringNotContainsString('Project Manager FK Teknik', $rows);
    }

    public function test_pagination_keeps_project_filter_but_pill_links_reset_page(): void
    {
        $projectWarehouse = Warehouse::where('code', 'W-PRJ-001')->firstOrFail();

        User::factory()->count(18)->create()->each(function (User $user) use ($projectWarehouse) {
            $user->warehouses()->attach($projectWarehouse);
        });

        $response = $this->actingAs($this->admin)->get(route('users.index', [
            'project' => 'PRJ-001',
            'page' => 2,
        ]));

        $response->assertOk();
        $response->assertSee('project=PRJ-001', false);

        $allPillHref = $this->pillHref($response->getContent(), 'Semua Pengguna');
        $this->assertNotNull($allPillHref);
        $this->assertSame(route('users.index'), $allPillHref);
    }

    public function test_invalid_project_value_falls_back_to_all_users(): void
    {
        $response = $this->actingAs($this->admin)->get(route('users.index', ['project' => 'TIDAK-ADA']));

        $response->assertOk();

        $rows = $this->tableBody($response->getContent());
        $this->assertStringContainsString('Site Engineer FK Teknik', $rows);
        $this->assertStringContainsString('Admin Logistik Pusat', $rows);
    }

    public function test_empty_state_shows_reset_link(): void
    {
        $response = $this->actingAs($this->admin)->get(route('users.index', [
            'project' => 'PRJ-001',
            'search' => 'TIDAK_ADA_PENGGUNA_INI',
        ]));

        $response->assertOk();

        $rows = $this->tableBody($response->getContent());
        $this->assertStringContainsString('Belum ada data pengguna yang sesuai dengan filter yang dipilih.', $rows);
        $this->assertStringContainsString(route('users.index'), $rows);
    }

    public function test_badge_counts_are_global_and_not_affected_by_filters(): void
    {
        $response = $this->actingAs($this->admin)->get(route('users.index', [
            'project' => 'PRJ-001',
            'search' => 'Site',
        ]));

        $response->assertOk();

        $totalUsers = User::count();
        $this->assertMatchesRegularExpression('/Semua Pengguna.*?>\s*' . $totalUsers . '\s*</s', $response->getContent());

        $rows = $this->tableBody($response->getContent());
        $this->assertStringContainsString('Site Engineer FK Teknik', $rows);
        $this->assertStringNotContainsString('Project Manager FK Teknik', $rows);
    }

    public function test_second_project_tab_filters_its_own_users(): void
    {
        $project = Project::where('code', 'PRJ-002')->firstOrFail();
        $warehouse = Warehouse::where('project_id', $project->id)->firstOrFail();

        $user = User::factory()->create(['name' => 'User Gedung B Unik']);
        $user->warehouses()->attach($warehouse);

        $response = $this->actingAs($this->admin)->get(route('users.index', ['project' => $project->code]));

        $response->assertOk();

        $rows = $this->tableBody($response->getContent());
        $this->assertStringContainsString('User Gedung B Unik', $rows);
        $this->assertStringContainsString('Proyek Pembangunan Gedung B', $rows);
    }

    public function test_filter_form_carries_active_project_as_hidden_input(): void
    {
        $response = $this->actingAs($this->admin)->get(route('users.index', [
            'project' => 'PRJ-001',
            'search' => 'Site',
        ]));

        $response->assertOk();
        $response->assertSee('<input type="hidden" name="project" value="PRJ-001">', false);

        $allResponse = $this->actingAs($this->admin)->get(route('users.index', ['project' => 'all']));
        $allResponse->assertDontSee('name="project"', false);
    }

    public function test_array_project_param_falls_back_to_all_users(): void
    {
        $response = $this->actingAs($this->admin)->get('/users?project[]=PRJ-001');

        $response->assertOk();

        $rows = $this->tableBody($response->getContent());
        $this->assertStringContainsString('Site Engineer FK Teknik', $rows);
        $this->assertStringContainsString('Admin Logistik Pusat', $rows);
    }
}
