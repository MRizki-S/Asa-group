<?php

namespace Database\Seeders\Permissions;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class UpahTukangMingguanPermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     * Aman dijalankan di production (idempotent: firstOrCreate & givePermissionTo).
     */
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $gudangPermissions = [
            // Master Tukang Terpadu (Harian & Borongan)
            'gudang.upah-tukang.master-tukang.read',
            'gudang.upah-tukang.master-tukang.create',
            'gudang.upah-tukang.master-tukang.edit',
            'gudang.upah-tukang.master-tukang.delete',

            // Daftar Pengajuan Upah Tukang Mingguan (3 Tab)
            'gudang.upah-tukang.pengajuan.read',
            'gudang.upah-tukang.pengajuan.detail',
            'gudang.upah-tukang.pengajuan.create',
            'gudang.upah-tukang.pengajuan.edit',
            'gudang.upah-tukang.pengajuan.submit',
            'gudang.upah-tukang.pengajuan.delete',
        ];

        $produksiPermissions = [
            // Tahap 1 Approval: Manager Produksi
            'produksi.upah-mingguan.persetujuan.read',
            'produksi.upah-mingguan.persetujuan.detail',
            'produksi.upah-mingguan.persetujuan.aksi',
        ];

        $keuanganPermissions = [
            // Tahap 2 Approval: Staf Akuntan / Keuangan
            'keuangan.upah-mingguan.persetujuan.read',
            'keuangan.upah-mingguan.persetujuan.detail',
            'keuangan.upah-mingguan.persetujuan.input-bon',
            'keuangan.upah-mingguan.persetujuan.aksi',
            'keuangan.upah-mingguan.persetujuan.export-excel',
        ];

        $allPermissions = array_merge(
            $gudangPermissions,
            $produksiPermissions,
            $keuanganPermissions
        );

        foreach ($allPermissions as $permission) {
            Permission::firstOrCreate(
                ['name' => $permission],
                ['guard_name' => 'web']
            );
        }

        // Superadmin: semua permission baru
        if ($superadmin = Role::where('name', 'Superadmin')->first()) {
            $superadmin->givePermissionTo($allPermissions);
        }

        // Admin Produksi / Gudang: Master Tukang & Pengajuan Upah Mingguan
        if ($adminGudang = Role::where('name', 'STAF ADMINISTRASI GUDANG')->first()) {
            $adminGudang->givePermissionTo($gudangPermissions);
        }

        // Manager Produksi: Tahap 1 Approval
        if ($managerProduksi = Role::where('name', 'MANAJER PRODUKSI')->first()) {
            $managerProduksi->givePermissionTo($produksiPermissions);
        }

        // Staf Akuntan & Staf Keuangan: Tahap 2 Approval + Bon + Export Excel
        foreach (['STAF AKUNTAN', 'STAF KEUANGAN'] as $roleName) {
            if ($role = Role::where('name', $roleName)->first()) {
                $role->givePermissionTo($keuanganPermissions);
            }
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
}
