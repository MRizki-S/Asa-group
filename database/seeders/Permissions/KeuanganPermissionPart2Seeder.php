<?php

namespace Database\Seeders\Permissions;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class KeuanganPermissionPart2Seeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Reset cache permission Spatie
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // 2. Daftar Permission Baru Fitur Keuangan
        $permissions = [

            // ==========================================
            // 1. EMPAT LAPORAN FINANSIAL INTI (BARU)
            // ==========================================
            // Laporan Laba Rugi
            'keuangan.laba-rugi.read',
            'keuangan.laba-rugi.export',

            // Laporan Perubahan Modal
            'keuangan.perubahan-modal.read',
            'keuangan.perubahan-modal.export',

            // Laporan Neraca (Balance Sheet)
            'keuangan.neraca.read',
            'keuangan.neraca.export',

            // Laporan Arus Kas (Cash Flow)
            'keuangan.arus-kas.read',
            'keuangan.arus-kas.export',

            // ==========================================
            // 2. TRANSAKSI JURNAL (AKSI KOREKSI / EDIT / HAPUS)
            // ==========================================
            'keuangan.transaksi-jurnal.update',
            'keuangan.transaksi-jurnal.delete',

            // ==========================================
            // 3. EKSPOR LAPORAN PEMBUKUAN
            // ==========================================
            'keuangan.laporan-jurnal.export',
            'keuangan.buku-besar.export',
            'keuangan.neraca-saldo.export',

            // ==========================================
            // 4. PERIODE KEUANGAN (FITUR GENERATE)
            // ==========================================
            'keuangan.periode.generate',
        ];

        // 3. Daftarkan / Insert Permission ke Database
        foreach ($permissions as $permissionName) {
            Permission::firstOrCreate([
                'name'       => $permissionName,
                'guard_name' => 'web',
            ]);
        }

        // 4. Assign Otomatis HANYA ke Role Superadmin (Role lain dibiarkan manual oleh user)
        $superadminRole = Role::where('name', 'Superadmin')
            ->where('guard_name', 'web')
            ->first();

        if ($superadminRole) {
            $superadminRole->givePermissionTo($permissions);
        }

        // 5. Reset cache kembali agar perubahan langsung terbaca
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
}
