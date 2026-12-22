<?php

namespace Tests\Feature;

use App\Models\MasterBarang;
use App\Models\MasterSatuan;
use App\Models\MasterTukang;
use App\Models\PembangunanUnit;
use App\Models\PembangunanUnitBahan;
use App\Models\PembangunanUnitQc;
use App\Models\PembangunanUnitTerminUpahHarian;
use App\Models\PembangunanUnitVendorOrder;
use App\Models\PembangunanUnitVendorOrderDetail;
use App\Models\Perumahaan;
use App\Models\Tahap;
use App\Models\Unit;
use App\Models\UpahHarianTukang;
use App\Models\UpahHarianTukangAlokasi;
use App\Models\UpahHarianTukangDetail;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class LaporanTerminPerBarangTest extends TestCase
{
    use DatabaseTransactions;

    protected $connectionsToTransact = ['mysql'];

    protected User $user;
    protected PembangunanUnit $pembangunanUnit;
    protected PembangunanUnitQc $qc1;
    protected PembangunanUnitQc $qc2;
    protected PembangunanUnitQc $qcServis;

    protected function setUp(): void
    {
        unset($_ENV['DB_CONNECTION'], $_SERVER['DB_CONNECTION'], $_ENV['DB_DATABASE'], $_SERVER['DB_DATABASE']);
        putenv('DB_CONNECTION');
        putenv('DB_DATABASE');
        parent::setUp();

        app()->make(PermissionRegistrar::class)->forgetCachedPermissions();

        $role = Role::where('name', 'Superadmin')->firstOrFail();

        $this->user = User::create([
            'nama_lengkap' => 'Test Superadmin Termin',
            'username' => 'test_termin_barang_' . uniqid(),
            'no_hp' => '081234567899',
            'password' => Hash::make('password'),
            'is_global' => 1,
        ]);
        $this->user->assignRole($role);

        $perum = Perumahaan::first() ?? Perumahaan::create([
            'nama_perumahaan' => 'Perum Test Termin ' . uniqid(),
            'alamat' => 'Jl. Test',
        ]);

        $tahap = Tahap::where('perumahaan_id', $perum->id)->first() ?? Tahap::create([
            'perumahaan_id' => $perum->id,
            'nama_tahap' => 'Tahap Test ' . uniqid(),
        ]);

        $blokId = DB::table('blok')->value('id');
        $typeId = DB::table('type')->value('id');

        $unit = Unit::create([
            'perumahaan_id' => $perum->id,
            'tahap_id' => $tahap->id,
            'blok_id' => $blokId,
            'type_id' => $typeId,
            'nama_unit' => 'TEST-TERMIN-' . uniqid(),
            'harga_final' => 300000000,
        ]);

        $this->pembangunanUnit = PembangunanUnit::create([
            'unit_id' => $unit->id,
            'perumahaan_id' => $perum->id,
            'tahap_id' => $tahap->id,
            'pengawas_id' => $this->user->id,
            'status_pembangunan' => 'proses',
            'subcon' => 'Mandor Test',
        ]);

        $this->qc1 = PembangunanUnitQc::create([
            'pembangunan_unit_id' => $this->pembangunanUnit->id,
            'qc_urutan_ke' => 1,
            'nama_qc' => 'QC 1 Pondasi',
            'bobot' => 50,
            'is_servis' => false,
        ]);

        $this->qc2 = PembangunanUnitQc::create([
            'pembangunan_unit_id' => $this->pembangunanUnit->id,
            'qc_urutan_ke' => 2,
            'nama_qc' => 'QC 2 Finishing',
            'bobot' => 50,
            'is_servis' => false,
        ]);

        $this->qcServis = PembangunanUnitQc::create([
            'pembangunan_unit_id' => $this->pembangunanUnit->id,
            'qc_urutan_ke' => 0,
            'nama_qc' => 'SERVIS / PASCA SERAH TERIMA',
            'bobot' => 0,
            'is_servis' => true,
        ]);
    }

    public function test_pembangunan_unit_show_displays_two_laporan_termin_options(): void
    {
        $response = $this->actingAs($this->user)
            ->get(route('produksi.pembangunanUnit.show', $this->pembangunanUnit->id));

        $response->assertStatus(200);
        $response->assertSee('Laporan Termin QC');
        $response->assertSee('Laporan Termin Per Barang');
        $response->assertSee(route('produksi.pembangunanUnit.laporanTermin.export', $this->pembangunanUnit->id), false);
        $response->assertSee(route('produksi.pembangunanUnit.laporanTerminPerBarang.export', $this->pembangunanUnit->id), false);
    }

    public function test_export_laporan_termin_per_barang_groups_materials_vendor_borongan_harian_and_servis(): void
    {
        $satuan = MasterSatuan::first() ?? MasterSatuan::create(['nama' => 'sak', 'kode' => 'SAK']);

        $barangStock = MasterBarang::create([
            'kode_barang' => 'STK-' . uniqid(),
            'nama_barang' => 'Semen Gresik Test',
            'base_unit_id' => $satuan->id,
            'is_stock' => true,
        ]);

        $barangDirect = MasterBarang::create([
            'kode_barang' => 'DIR-' . uniqid(),
            'nama_barang' => 'Pasir Pasang Direct Test',
            'base_unit_id' => $satuan->id,
            'is_stock' => false,
        ]);

        // Material Stock across QC 1 & QC 2 (aggregated: 10 + 5 = 15, total: 500000 + 260000 = 760000)
        PembangunanUnitBahan::create([
            'pembangunan_unit_id' => $this->pembangunanUnit->id,
            'pembangunan_unit_qc_id' => $this->qc1->id,
            'barang_id' => $barangStock->id,
            'nama_barang' => $barangStock->nama_barang,
            'satuan' => $satuan->nama,
            'jumlah_pakai' => 10,
            'harga_total_snapshot' => 500000,
        ]);
        PembangunanUnitBahan::create([
            'pembangunan_unit_id' => $this->pembangunanUnit->id,
            'pembangunan_unit_qc_id' => $this->qc2->id,
            'barang_id' => $barangStock->id,
            'nama_barang' => $barangStock->nama_barang,
            'satuan' => $satuan->nama,
            'jumlah_pakai' => 5,
            'harga_total_snapshot' => 260000,
        ]);

        // Material Direct across QC 1 & QC 2 (aggregated: 2 + 3 = 5, total: 400000 + 600000 = 1000000)
        PembangunanUnitBahan::create([
            'pembangunan_unit_id' => $this->pembangunanUnit->id,
            'pembangunan_unit_qc_id' => $this->qc1->id,
            'barang_id' => $barangDirect->id,
            'nama_barang' => $barangDirect->nama_barang,
            'satuan' => $satuan->nama,
            'jumlah_pakai' => 2,
            'harga_total_snapshot' => 400000,
        ]);
        PembangunanUnitBahan::create([
            'pembangunan_unit_id' => $this->pembangunanUnit->id,
            'pembangunan_unit_qc_id' => $this->qc2->id,
            'barang_id' => $barangDirect->id,
            'nama_barang' => $barangDirect->nama_barang,
            'satuan' => $satuan->nama,
            'jumlah_pakai' => 3,
            'harga_total_snapshot' => 600000,
        ]);

        // Servis Materials (Stock: 100000, Direct: 150000)
        PembangunanUnitBahan::create([
            'pembangunan_unit_id' => $this->pembangunanUnit->id,
            'pembangunan_unit_qc_id' => $this->qcServis->id,
            'barang_id' => $barangStock->id,
            'nama_barang' => $barangStock->nama_barang,
            'satuan' => $satuan->nama,
            'jumlah_pakai' => 2,
            'harga_total_snapshot' => 100000,
        ]);
        PembangunanUnitBahan::create([
            'pembangunan_unit_id' => $this->pembangunanUnit->id,
            'pembangunan_unit_qc_id' => $this->qcServis->id,
            'barang_id' => $barangDirect->id,
            'nama_barang' => $barangDirect->nama_barang,
            'satuan' => $satuan->nama,
            'jumlah_pakai' => 1,
            'harga_total_snapshot' => 150000,
        ]);

        // Vendor (selesai: 1500000; diproses should be excluded)
        $vendorSelesai = PembangunanUnitVendorOrder::create([
            'nomor_pengajuan' => 'VND-TEST-' . uniqid(),
            'pembangunan_unit_id' => $this->pembangunanUnit->id,
            'pembangunan_unit_qc_id' => $this->qc1->id,
            'tanggal' => '2026-12-10',
            'status' => 'selesai',
            'created_by' => $this->user->id,
            'acc_by' => $this->user->id,
            'tanggal_acc' => now(),
        ]);
        PembangunanUnitVendorOrderDetail::create([
            'vendor_order_id' => $vendorSelesai->id,
            'pekerjaan' => 'Pemasangan Kanopi',
            'nama_vendor' => 'CV Baja Mandiri',
            'nominal' => 1500000,
        ]);

        $vendorPending = PembangunanUnitVendorOrder::create([
            'nomor_pengajuan' => 'VND-PEND-' . uniqid(),
            'pembangunan_unit_id' => $this->pembangunanUnit->id,
            'pembangunan_unit_qc_id' => $this->qc1->id,
            'tanggal' => '2026-12-11',
            'status' => 'diproses',
            'created_by' => $this->user->id,
        ]);
        PembangunanUnitVendorOrderDetail::create([
            'vendor_order_id' => $vendorPending->id,
            'pekerjaan' => 'Vendor Belum ACC',
            'nama_vendor' => 'CV Pending',
            'nominal' => 999999,
        ]);

        // Gaji Tukang Harian: 300000
        $tukang = MasterTukang::create([
            'kode' => 'TKG-' . uniqid(),
            'nama_tukang' => 'Tukang Test Harian',
            'jenis_referensi' => 'perumahan',
            'gaji_harian_default' => 150000,
            'jam_kerja_default' => 8,
            'status' => true,
        ]);
        $pengajuanUht = UpahHarianTukang::create([
            'nomor_upah_harian' => 'UHT-TEST-' . uniqid(),
            'jenis_referensi' => 'perumahan',
            'tanggal_mulai' => '2026-12-01',
            'tanggal_selesai' => '2026-12-02',
            'status' => 'disetujui',
            'created_by' => $this->user->id,
            'approved_by' => $this->user->id,
            'approved_at' => now(),
        ]);
        $uhtDetail = UpahHarianTukangDetail::create([
            'upah_harian_tukang_id' => $pengajuanUht->id,
            'tukang_id' => $tukang->id,
            'tanggal' => '2026-12-01',
            'status_kehadiran' => true,
            'gaji_harian_default_snapshot' => 150000,
            'jam_default_snapshot' => 8,
            'nominal_harian_final' => 300000,
            'jam_kerja' => 8,
        ]);
        $alokasi = UpahHarianTukangAlokasi::create([
            'upah_harian_tukang_detail_id' => $uhtDetail->id,
            'referensi_jenis' => 'pembangunan_unit',
            'referensi_id' => $this->pembangunanUnit->id,
            'jenis' => 'normal',
            'jam_kerja' => 8,
            'tarif_per_jam' => 37500,
            'subtotal' => 300000,
        ]);
        PembangunanUnitTerminUpahHarian::create([
            'pembangunan_unit_id' => $this->pembangunanUnit->id,
            'upah_harian_tukang_alokasi_id' => $alokasi->id,
            'tanggal' => '2026-12-01',
            'tukang_id' => $tukang->id,
            'jenis' => 'normal',
            'jam_kerja' => 8,
            'nominal' => 300000,
        ]);

        // Export Laporan Termin Per Barang
        $res = $this->actingAs($this->user)
            ->get(route('produksi.pembangunanUnit.laporanTerminPerBarang.export', $this->pembangunanUnit->id));
        $res->assertStatus(200);

        $tmpFile = tempnam(sys_get_temp_dir(), 'termin_barang_') . '.xlsx';
        file_put_contents($tmpFile, $res->streamedContent());
        $spreadsheet = IOFactory::load($tmpFile);
        @unlink($tmpFile);

        $sheet = $spreadsheet->getActiveSheet();
        $rows = $sheet->toArray();
        $flatText = collect($rows)->flatten()->filter(fn($v) => $v !== null && $v !== '')->implode(' | ');

        $this->assertStringContainsString('LAPORAN TERMIN PER BARANG PEMBANGUNAN UNIT', $flatText);
        $this->assertStringContainsString('1. MATERIAL STOCK', $flatText);
        $this->assertStringContainsString('2. MATERIAL DIRECT', $flatText);
        $this->assertStringContainsString('3. PEKERJAAN VENDOR', $flatText);
        $this->assertStringContainsString('4. GAJI TUKANG BORONGAN', $flatText);
        $this->assertStringContainsString('5. GAJI TUKANG HARIAN', $flatText);
        $this->assertStringContainsString('SERVIS', $flatText);
        $this->assertStringContainsString('1. MATERIAL BARANG STOCK (SERVIS)', $flatText);
        $this->assertStringContainsString('2. MATERIAL BARANG DIRECT (SERVIS)', $flatText);
        $this->assertStringContainsString('3. GAJI HARIAN (SERVIS)', $flatText);

        // Aggregated quantities
        $this->assertStringContainsString('15 ' . $satuan->nama, $flatText);
        $this->assertStringContainsString('5 ' . $satuan->nama, $flatText);

        // Vendor & Upah Harian
        $this->assertStringContainsString('Pemasangan Kanopi', $flatText);
        $this->assertStringContainsString('CV Baja Mandiri', $flatText);
        $this->assertStringNotContainsString('Vendor Belum ACC', $flatText);
        $this->assertStringContainsString('Tidak ada data gaji tukang borongan.', $flatText);
        $this->assertStringContainsString($pengajuanUht->nomor_upah_harian, $flatText);
        $this->assertStringContainsString('Tidak ada data gaji harian servis.', $flatText);

        // Verify exact totals by row label
        $findRowAmount = function (string $label) use ($rows, $sheet) {
            foreach ($rows as $idx => $r) {
                if (($r[0] ?? null) === $label) {
                    return (float) $sheet->getCell('E' . ($idx + 1))->getValue();
                }
            }
            $this->fail("Row label '{$label}' not found in spreadsheet.");
        };

        $this->assertEquals(760000, $findRowAmount('SUBTOTAL MATERIAL STOCK'));
        $this->assertEquals(1000000, $findRowAmount('SUBTOTAL MATERIAL DIRECT'));
        $this->assertEquals(1500000, $findRowAmount('SUBTOTAL PEKERJAAN VENDOR'));
        $this->assertEquals(0, $findRowAmount('SUBTOTAL GAJI TUKANG BORONGAN'));
        $this->assertEquals(300000, $findRowAmount('SUBTOTAL GAJI TUKANG HARIAN'));
        $this->assertEquals(3560000, $findRowAmount('TOTAL BIAYA KESELURUHAN (MATERIAL + VENDOR + GAJI)'));

        $this->assertEquals(100000, $findRowAmount('SUBTOTAL MATERIAL BARANG STOCK SERVIS'));
        $this->assertEquals(150000, $findRowAmount('SUBTOTAL MATERIAL BARANG DIRECT SERVIS'));
        $this->assertEquals(0, $findRowAmount('SUBTOTAL GAJI HARIAN SERVIS'));
        $this->assertEquals(250000, $findRowAmount('SUBTOTAL REALISASI SERVIS'));
        $this->assertEquals(3810000, $findRowAmount('TOTAL BIAYA KESELURUHAN (MATERIAL + VENDOR + GAJI) + Servis Unit'));
    }
}
