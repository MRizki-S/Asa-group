<?php

namespace Database\Seeders\Permissions;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class PembangunanUnitVendorPermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = [
            'gudang.pekerjaan-vendor.read',
            'gudang.pekerjaan-vendor.create',
            'gudang.pekerjaan-vendor.edit',
            'gudang.pekerjaan-vendor.delete',
            'gudang.pekerjaan-vendor.aksi',
            'gudang.pekerjaan-vendor.history',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(
                ['name' => $permission],
                ['guard_name' => 'web']
            );
        }

        if ($superadmin = Role::where('name', 'Superadmin')->first()) {
            $superadmin->givePermissionTo($permissions);
        }

        if ($adminGudang = Role::where('name', 'STAF ADMINISTRASI GUDANG')->first()) {
            $adminGudang->givePermissionTo([
                'gudang.pekerjaan-vendor.read',
                'gudang.pekerjaan-vendor.create',
                'gudang.pekerjaan-vendor.edit',
                'gudang.pekerjaan-vendor.delete',
                'gudang.pekerjaan-vendor.history',
            ]);
        }

        if ($spvLogistik = Role::where('name', 'SPV LOGISTIK & PENGADAAN')->first()) {
            $spvLogistik->givePermissionTo([
                'gudang.pekerjaan-vendor.read',
                'gudang.pekerjaan-vendor.aksi',
                'gudang.pekerjaan-vendor.history',
            ]);
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
}
