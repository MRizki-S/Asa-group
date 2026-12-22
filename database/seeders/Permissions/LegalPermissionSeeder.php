<?php

namespace Database\Seeders\Permissions;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class LegalPermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        if ($legacy = Permission::where('name', 'legal.sertifikat.delete-history')->where('guard_name', 'web')->first()) {
            if (Permission::where('name', 'legal.sertifikat.history-delete')->where('guard_name', 'web')->exists()) {
                $legacy->delete();
            } else {
                $legacy->update(['name' => 'legal.sertifikat.history-delete']);
            }
        }

        $permissions = [
            // Sirkulasi & Posisi Sertifikat
            'legal.sertifikat.read',
            'legal.sertifikat.view-all',
            'legal.sertifikat.dashboard',
            'legal.sertifikat.create',
            'legal.sertifikat.edit',
            'legal.sertifikat.delete',
            'legal.sertifikat.history-delete',
            'legal.sertifikat.history',
            'legal.sertifikat.export',
            'legal.sertifikat.import',
            'legal.sertifikat.aksi-arsip',

            // Order Sertifikat
            'legal.order-sertifikat.read',
            'legal.order-sertifikat.create',
            'legal.order-sertifikat.edit-order',
            'legal.order-sertifikat.cancel',
            'legal.order-sertifikat.konfirmasi-proses',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(
                ['name' => $permission, 'guard_name' => 'web']
            );
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
}
