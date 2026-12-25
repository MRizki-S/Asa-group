<?php

namespace Database\Seeders;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;

use Database\Seeders\Master\AkunKeuanganSeeder;
use Database\Seeders\Master\KategoriAkunKeuanganSeeder;
use Database\Seeders\Master\MasterBankSeeder;
use Database\Seeders\Master\MasterKprDokumenSeeder;
use Database\Seeders\Master\PerumahaanSeeder as MasterPerumahaanSeeder;
use Database\Seeders\Master\UbsSeeder as MasterUbsSeeder;
use Database\Seeders\Permissions\EtalasePermissionSeeder;
use Database\Seeders\Permissions\KeuanganPermissionPart1;
use Database\Seeders\Permissions\KeuanganPermissionPart2Seeder;
use Database\Seeders\Permissions\KeuanganUpahHarianSeeder;
use Database\Seeders\Permissions\MarketingPermissionSeeder;
use Database\Seeders\Permissions\MasterAgenPermissionSeeder;
use Database\Seeders\Permissions\SuperadminMenuPermissionSeeder;
use Database\Seeders\Permissions\KpiPermissionSeeder;
use Database\Seeders\Permissions\TargetMarketingPermissionSeeder;
use Database\Seeders\Permissions\ProduksiPermissionSeeder;
use Database\Seeders\Permissions\MenuGudangSeeder;
use Database\Seeders\Permissions\PembangunanLainPermissionSeeder;
use Database\Seeders\Permissions\PembangunanUnitVendorPermissionSeeder;
use Database\Seeders\Permissions\UpahTukangMingguanPermissionSeeder;
use Database\Seeders\Permissions\HrManagementPermissionSeeder;
use Database\Seeders\Permissions\LegalPermissionSeeder;
use Database\Seeders\Roles\ManagerDukunganLayananRoleSeeder;
use Database\Seeders\Roles\MarketingRoleSeeder;
use Database\Seeders\Roles\ProjectManagerRoleSeeder;
use Database\Seeders\Roles\StaffAdminUmumRoleSeeder;
use Database\Seeders\Roles\StaffAkuntansiRoleSeeder;
use Database\Seeders\Roles\StaffKprRoleSeeder;
use Database\Seeders\Roles\SuperadminRoleSeeder;
use Database\Seeders\Roles\ProduksiRoleSeeder;
use Database\Seeders\Users\UsersKeuanganSystemSeeder;
use Database\Seeders\Users\UsersMarketingSystemSeeder;
use Database\Seeders\Roles\KpiRoleSeeder;
use Database\Seeders\Users\UsersKpiSystemSeeder;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {

        // PERMISSION (MASTER)
        $this->call([
            // Marketing Sistem
            EtalasePermissionSeeder::class,
            MarketingPermissionSeeder::class,
            SuperadminMenuPermissionSeeder::class,
            MasterAgenPermissionSeeder::class,
            TargetMarketingPermissionSeeder::class,

            // Keuangan Sistem
            KeuanganPermissionPart1::class,
            KeuanganPermissionPart2Seeder::class,
            KeuanganUpahHarianSeeder::class,

            // Kpi
            KpiPermissionSeeder::class,

            // Produksi Sistem
            ProduksiPermissionSeeder::class,

            // Gudang Sistem
            MenuGudangSeeder::class,
            PembangunanUnitVendorPermissionSeeder::class,
            UpahTukangMingguanPermissionSeeder::class,

            // Pembangunan Lain-lain Sistem
            PembangunanLainPermissionSeeder::class,

            // HR Management Sistem
            HrManagementPermissionSeeder::class,

            // Legal Sistem
            LegalPermissionSeeder::class,
        ]);

        // Role >> Assign permission (Saat ini masih selesai di marketing sistem)
        $this->call([
            SuperadminRoleSeeder::class,
            // HUB
            ManagerDukunganLayananRoleSeeder::class,

            // Marketing Akun Role
            ProjectManagerRoleSeeder::class,
            StaffAdminUmumRoleSeeder::class,
            StaffKprRoleSeeder::class,
            MarketingRoleSeeder::class,

            // Keuangan
            StaffAkuntansiRoleSeeder::class,

            // Kpi
            KpiRoleSeeder::class,

            // Produksi
            ProduksiRoleSeeder::class,

        ]);

        // 3. Master Data
        $this->call([
            MasterUbsSeeder::class,

            // Master Data Marketing
            MasterPerumahaanSeeder::class,
            \Database\Seeders\Master\MasterBankSeeder::class,
            \Database\Seeders\Master\MasterKprDokumenSeeder::class,

            // Master Data Keuangan
            KategoriAkunKeuanganSeeder::class,
            AkunKeuanganSeeder::class,

            // Devisi
            \Database\Seeders\Master\DevisiSeeder::class,

            // Supplier
            \Database\Seeders\Master\MasterSupplierSeeder::class,
        ]);

        // 4. Users
        $this->call([
            // User Marketing Sistem
            UsersMarketingSystemSeeder::class,

            // User Keuangan Sistem
            UsersKeuanganSystemSeeder::class,

            // User Kpi Sistem
            UsersKpiSystemSeeder::class,
            KaryawanSeeder::class,
        ]);

        // 5. KPI Indicator
        $this->call([
            KpiIndicatorSeeder::class,
        ]);
    }
}
