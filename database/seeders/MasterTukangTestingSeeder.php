<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MasterTukangTestingSeeder extends Seeder
{
    public function run(): void
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        DB::table('upah_harian_tukang_alokasi')->truncate();
        DB::table('upah_harian_tukang_rekap')->truncate();
        DB::table('upah_harian_tukang_detail')->truncate();
        DB::table('upah_harian_tukang')->truncate();
        DB::table('master_tukang')->truncate();
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');

        $now = now();

        DB::table('master_tukang')->insert([
            [
                'kode'                => 'TKG-0001',
                'nama_tukang'         => 'Budi Santoso',
                'jenis_tukang'        => 'harian',
                'jenis_referensi'     => 'perumahan',
                'gaji_harian_default' => 150000,
                'jam_kerja_default'   => 8,
                'nama_bank'           => 'BCA',
                'nomor_rekening'      => '1234567890',
                'atas_nama_rekening'  => 'Budi Santoso',
                'status'              => true,
                'created_at'          => $now,
                'updated_at'          => $now,
            ],
            [
                'kode'                => 'TKG-0002',
                'nama_tukang'         => 'Ahmad Fauzi',
                'jenis_tukang'        => 'harian',
                'jenis_referensi'     => 'perumahan',
                'gaji_harian_default' => 135000,
                'jam_kerja_default'   => 8,
                'nama_bank'           => 'BRI',
                'nomor_rekening'      => '0098765432101',
                'atas_nama_rekening'  => 'Ahmad Fauzi',
                'status'              => true,
                'created_at'          => $now,
                'updated_at'          => $now,
            ],
            [
                'kode'                => 'TKG-0003',
                'nama_tukang'         => 'Hendra Wijaya',
                'jenis_tukang'        => 'harian',
                'jenis_referensi'     => 'mangoon',
                'gaji_harian_default' => 145000,
                'jam_kerja_default'   => 8,
                'nama_bank'           => 'Mandiri',
                'nomor_rekening'      => '1420012345678',
                'atas_nama_rekening'  => 'Hendra Wijaya',
                'status'              => true,
                'created_at'          => $now,
                'updated_at'          => $now,
            ],
            [
                'kode'                => 'TKG-0004',
                'nama_tukang'         => 'Pak Slamet (Kepala Borongan)',
                'jenis_tukang'        => 'borongan',
                'jenis_referensi'     => 'perumahan',
                'gaji_harian_default' => 0,
                'jam_kerja_default'   => 8,
                'nama_bank'           => 'BCA',
                'nomor_rekening'      => '0891234567',
                'atas_nama_rekening'  => 'Slamet Riyadi',
                'status'              => true,
                'created_at'          => $now,
                'updated_at'          => $now,
            ],
            [
                'kode'                => 'TKG-0005',
                'nama_tukang'         => 'Pak Joko (Kepala Borongan)',
                'jenis_tukang'        => 'borongan',
                'jenis_referensi'     => 'perumahan',
                'gaji_harian_default' => 0,
                'jam_kerja_default'   => 8,
                'nama_bank'           => 'Mandiri',
                'nomor_rekening'      => '1420098765432',
                'atas_nama_rekening'  => 'Joko Susilo',
                'status'              => true,
                'created_at'          => $now,
                'updated_at'          => $now,
            ],
        ]);
    }
}
