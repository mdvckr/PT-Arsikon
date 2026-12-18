<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Warehouse;
use App\Support\RolePermissionDefinitions;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleAndPermissionSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // Rename canonical roles that changed names so existing data keeps its assignment.
        $roleRenames = [
            'Admin Gudang Pusat' => 'Admin Logistik Pusat',
            'Admin Gudang Proyek' => 'Admin Logistik Proyek',
            'Admin PO' => 'Admin Pengadaan',
            'Admin PO Proyek' => 'Admin Pengadaan Proyek',
        ];
        foreach ($roleRenames as $old => $new) {
            Role::where('name', $old)->update(['name' => $new]);
        }

        // Remove legacy aliases and detached users.
        $legacyRoles = [
            'Admin', 'User', 'Admin Proyek', 'admin-po-nota', 'po_nota_harian',
            'po_lapangan', 'admin_pusat', 'admin_po', 'admin_po_proyek', 'Karyawan', 'karyawan',
        ];
        Role::whereIn('name', $legacyRoles)->each(function ($legacyRole) {
            $legacyRole->users()->detach();
            $legacyRole->permissions()->detach();
            $legacyRole->delete();
        });

        foreach (RolePermissionDefinitions::permissions() as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }

        // Owner: read-only / view-only
        $ownerRole = Role::firstOrCreate(['name' => 'Owner']);
        $ownerRole->syncPermissions(
            Permission::where('name', 'like', 'view %')->get()
        );

        // Admin Pusat: full access
        $adminPusatRole = Role::firstOrCreate(['name' => 'Admin Pusat']);
        $adminPusatRole->syncPermissions(Permission::all());

        foreach (['Admin Logistik Pusat', 'Admin Logistik Proyek', 'Site Engineer', 'Site Manager', 'Project Manager', 'Admin Pengadaan', 'Admin Pengadaan Proyek'] as $roleName) {
            $role = Role::firstOrCreate(['name' => $roleName]);
            $permissions = RolePermissionDefinitions::rolePermissions($roleName);
            $role->syncPermissions($permissions ?? []);
        }

        $centralWarehouse = Warehouse::firstOrCreate(
            ['code' => 'W-CENTRAL'],
            [
                'name' => 'Gudang Pusat PT Arsikon',
                'type' => 'central',
                'is_central' => true,
                'address' => 'Jl. Pasir Luhur No.1, Taranan, Sinduharjo, Kec. Ngaglik, Kabupaten Sleman, Daerah Istimewa Yogyakarta 55581',
            ]
        );

        $defaultPassword = Hash::make(env('SEED_DEFAULT_PASSWORD', 'password123'));

        $masterAdmin = User::updateOrCreate(
            ['email' => 'admin.pusat@arsikon.co.id'],
            ['name' => 'Master Admin', 'password' => $defaultPassword]
        );
        $masterAdmin->syncRoles(['Admin Pusat']);
        $masterAdmin->warehouses()->sync([$centralWarehouse->id]);
    }
}
