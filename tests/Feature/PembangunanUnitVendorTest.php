<?php

namespace Tests\Feature;

use App\Models\MasterSupplier;
use App\Models\PembangunanUnit;
use App\Models\PembangunanUnitQc;
use App\Models\PembangunanUnitVendorOrder;
use App\Models\Perumahaan;
use App\Models\Tahap;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class PembangunanUnitVendorTest extends TestCase
{
    use DatabaseTransactions;

    protected $connectionsToTransact = ['mysql'];

    protected User $adminGudang;
    protected User $spvLogistik;
    protected User $produksiUser;
    protected PembangunanUnit $unitProses;
    protected PembangunanUnit $unitSelesai;
    protected PembangunanUnitQc $qcReguler;
    protected PembangunanUnitQc $qcServis;

    protected function setUp(): void
    {
        unset($_ENV['DB_CONNECTION'], $_SERVER['DB_CONNECTION'], $_ENV['DB_DATABASE'], $_SERVER['DB_DATABASE']);
        putenv('DB_CONNECTION');
        putenv('DB_DATABASE');
        parent::setUp();

        app()->make(PermissionRegistrar::class)->forgetCachedPermissions();

        $roleAdmin = Role::where('name', 'STAF ADMINISTRASI GUDANG')->firstOrFail();
        $roleSpv = Role::where('name', 'SPV LOGISTIK & PENGADAAN')->firstOrFail();
        $roleProduksi = Role::where('name', 'PENGAWAS PROYEK (UNIT)')->firstOrFail();

        $this->adminGudang = User::create([
            'nama_lengkap' => 'Test Tarisa Admin Gudang',
            'username' => 'test_tarisa_vendor_' . uniqid(),
            'no_hp' => '081234567890',
            'password' => Hash::make('password'),
            'is_global' => 1,
        ]);
        $this->adminGudang->assignRole($roleAdmin);

        $this->spvLogistik = User::create([
            'nama_lengkap' => 'Test SPV Logistik & Pengadaan',
            'username' => 'test_spv_vendor_' . uniqid(),
            'no_hp' => '081234567891',
            'password' => Hash::make('password'),
            'is_global' => 1,
        ]);
        $this->spvLogistik->assignRole($roleSpv);

        $perum = Perumahaan::first() ?? Perumahaan::create([
            'nama_perumahaan' => 'Perum Test Vendor ' . uniqid(),
            'alamat' => 'Jl. Test',
        ]);

        $this->produksiUser = User::create([
            'nama_lengkap' => 'Test Pengawas Unit',
            'username' => 'test_pengawas_vendor_' . uniqid(),
            'no_hp' => '081234567892',
            'password' => Hash::make('password'),
            'perumahaan_id' => $perum->id,
            'is_global' => 0,
        ]);
        $this->produksiUser->assignRole($roleProduksi);

        $tahap = Tahap::where('perumahaan_id', $perum->id)->first() ?? Tahap::create([
            'perumahaan_id' => $perum->id,
            'nama_tahap' => 'Tahap Test ' . uniqid(),
        ]);

        $blokId = DB::table('blok')->value('id');
        $typeId = DB::table('type')->value('id');

        $unit1 = Unit::create([
            'perumahaan_id' => $perum->id,
            'tahap_id' => $tahap->id,
            'blok_id' => $blokId,
            'type_id' => $typeId,
            'nama_unit' => 'TEST-PROSES-' . uniqid(),
            'harga_final' => 300000000,
        ]);

        $unit2 = Unit::create([
            'perumahaan_id' => $perum->id,
            'tahap_id' => $tahap->id,
            'blok_id' => $blokId,
            'type_id' => $typeId,
            'nama_unit' => 'TEST-SELESAI-' . uniqid(),
            'harga_final' => 300000000,
        ]);

        $this->unitProses = PembangunanUnit::create([
            'unit_id' => $unit1->id,
            'perumahaan_id' => $perum->id,
            'tahap_id' => $tahap->id,
            'pengawas_id' => $this->produksiUser->id,
            'status_pembangunan' => 'proses',
            'subcon' => 'Mandor A',
        ]);

        $this->unitSelesai = PembangunanUnit::create([
            'unit_id' => $unit2->id,
            'perumahaan_id' => $perum->id,
            'tahap_id' => $tahap->id,
            'pengawas_id' => $this->produksiUser->id,
            'status_pembangunan' => 'selesai',
            'subcon' => 'Mandor B',
        ]);

        $this->qcReguler = PembangunanUnitQc::create([
            'pembangunan_unit_id' => $this->unitProses->id,
            'qc_urutan_ke' => 1,
            'nama_qc' => 'Pondasi & Struktur Test',
            'bobot' => 100,
            'is_servis' => false,
        ]);

        $this->qcServis = PembangunanUnitQc::create([
            'pembangunan_unit_id' => $this->unitProses->id,
            'qc_urutan_ke' => 99,
            'nama_qc' => 'SERVIS / PASCA SERAH TERIMA',
            'bobot' => 0,
            'is_servis' => true,
        ]);
    }

    public function test_admin_gudang_can_view_create_form_only_with_proses_units_and_non_servis_qcs(): void
    {
        $res = $this->actingAs($this->adminGudang)->get(route('gudang.pekerjaanVendor.create'));
        $res->assertStatus(200);
        $res->assertSee($this->unitProses->unit->nama_unit);
        $res->assertDontSee($this->unitSelesai->unit->nama_unit);
        $res->assertDontSee('<datalist', false);

        $qcRes = $this->actingAs($this->adminGudang)->getJson(
            route('gudang.pekerjaanVendor.qcList', $this->unitProses->id)
        );
        $qcRes->assertStatus(200)
            ->assertJsonCount(1, 'qcs')
            ->assertJsonFragment(['label' => 'QC 1 - Pondasi & Struktur Test']);

        $this->actingAs($this->adminGudang)
            ->getJson(route('gudang.pekerjaanVendor.qcList', $this->unitSelesai->id))
            ->assertStatus(404);
    }

    public function test_admin_gudang_cannot_store_for_selesai_unit_or_servis_qc(): void
    {
        $this->actingAs($this->adminGudang)->postJson(route('gudang.pekerjaanVendor.store'), [
            'pembangunan_unit_id' => $this->unitSelesai->id,
            'pembangunan_unit_qc_id' => $this->qcReguler->id,
            'tanggal' => '2026-12-02',
            'items' => [
                ['pekerjaan' => 'Vendor Listrik', 'nominal' => 1500000],
            ],
        ])->assertStatus(422);

        $this->actingAs($this->adminGudang)->postJson(route('gudang.pekerjaanVendor.store'), [
            'pembangunan_unit_id' => $this->unitProses->id,
            'pembangunan_unit_qc_id' => $this->qcServis->id,
            'tanggal' => '2026-12-02',
            'items' => [
                ['pekerjaan' => 'Vendor Kusen', 'nominal' => 2500000],
            ],
        ])->assertStatus(422);
    }

    public function test_full_vendor_workflow_from_admin_gudang_to_spv_acc_and_termin_export(): void
    {
        // 1. Admin Gudang input 2 pekerjaan vendor pada 1 unit + 1 QC
        $storeRes = $this->actingAs($this->adminGudang)->postJson(route('gudang.pekerjaanVendor.store'), [
            'pembangunan_unit_id' => $this->unitProses->id,
            'pembangunan_unit_qc_id' => $this->qcReguler->id,
            'tanggal' => '2026-12-02',
            'catatan' => 'Instalasi tahap 1',
            'items' => [
                ['pekerjaan' => 'Vendor Listrik', 'nama_vendor' => 'CV Listrik Sejahtera', 'nominal' => 1500000],
                ['pekerjaan' => 'Vendor Kusen', 'nama_vendor' => null, 'nominal' => 2500000, 'keterangan' => 'Kusen pintu depan'],
            ],
        ]);
        $storeRes->assertStatus(200);

        $orderId = $storeRes->json('order_id');
        $order = PembangunanUnitVendorOrder::with('details')->findOrFail($orderId);
        $this->assertEquals('diproses', $order->status);
        $this->assertCount(2, $order->details);
        $this->assertEquals(4000000, $order->total_nominal);

        // 2. Admin Gudang melihat daftar & detail
        $this->actingAs($this->adminGudang)
            ->get(route('gudang.pekerjaanVendor.index'))
            ->assertStatus(200)
            ->assertSee($order->nomor_pengajuan);

        $this->actingAs($this->adminGudang)
            ->get(route('gudang.pekerjaanVendor.show', $order->id))
            ->assertStatus(200)
            ->assertSee('Vendor Listrik');

        // 3. Admin Gudang tidak bisa ACC atau Tolak
        $this->actingAs($this->adminGudang)
            ->patch(route('gudang.pekerjaanVendor.acc', $order->id))
            ->assertStatus(403);

        $this->actingAs($this->adminGudang)
            ->patch(route('gudang.pekerjaanVendor.tolak', $order->id), ['alasan_tolak' => 'Test'])
            ->assertStatus(403);

        // 4. SPV tidak bisa Create atau Delete
        $this->actingAs($this->spvLogistik)
            ->get(route('gudang.pekerjaanVendor.create'))
            ->assertStatus(403);

        $this->actingAs($this->spvLogistik)
            ->delete(route('gudang.pekerjaanVendor.destroy', $order->id))
            ->assertStatus(403);

        // 5. Admin Gudang update tanggal sebelum ACC
        $this->actingAs($this->adminGudang)
            ->patch(route('gudang.pekerjaanVendor.updateTanggal', $order->id), ['tanggal' => '2026-12-03'])
            ->assertRedirect();
        $this->assertEquals('2026-12-03', $order->fresh()->tanggal->format('Y-m-d'));

        // 6. SPV menolak pengajuan
        $this->actingAs($this->spvLogistik)
            ->patch(route('gudang.pekerjaanVendor.tolak', $order->id), ['alasan_tolak' => 'Nominal kusen perlu direvisi'])
            ->assertRedirect();
        $order->refresh();
        $this->assertEquals('ditolak', $order->status);
        $this->assertEquals('Nominal kusen perlu direvisi', $order->alasan_tolak);

        // 7. Admin Gudang buka form edit, simpan perubahan, dan ajukan ulang
        $this->actingAs($this->adminGudang)
            ->get(route('gudang.pekerjaanVendor.edit', $order->id))
            ->assertStatus(200);

        $this->actingAs($this->adminGudang)->putJson(route('gudang.pekerjaanVendor.update', $order->id), [
            'pembangunan_unit_qc_id' => $this->qcReguler->id,
            'tanggal' => '2026-12-03',
            'catatan' => 'Sudah direvisi',
            'items' => [
                ['pekerjaan' => 'Vendor Listrik', 'nama_vendor' => 'CV Listrik Sejahtera', 'nominal' => 1500000],
                ['pekerjaan' => 'Vendor Kusen', 'nama_vendor' => 'UD Kayu Jaya', 'nominal' => 2200000],
            ],
        ])->assertStatus(200);

        $this->actingAs($this->adminGudang)
            ->patch(route('gudang.pekerjaanVendor.resubmit', $order->id), ['catatan' => 'Diajukan ulang'])
            ->assertRedirect();
        $order->refresh();
        $this->assertEquals('diproses', $order->status);

        // 8. SPV ACC pengajuan
        $this->actingAs($this->spvLogistik)
            ->patch(route('gudang.pekerjaanVendor.acc', $order->id))
            ->assertRedirect();
        $order->refresh();
        $this->assertEquals('selesai', $order->status);
        $this->assertEquals($this->spvLogistik->id, $order->acc_by);
        $this->assertNotNull($order->tanggal_acc);

        // 9. SPV melihat riwayat
        $this->actingAs($this->spvLogistik)
            ->get(route('gudang.pekerjaanVendor.history'))
            ->assertStatus(200)
            ->assertSee($order->nomor_pengajuan);

        // 10. Pengajuan selesai tidak dapat dihapus
        $this->actingAs($this->adminGudang)
            ->delete(route('gudang.pekerjaanVendor.destroy', $order->id))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('pembangunan_unit_vendor_orders', ['id' => $order->id]);

        // 11. Tampil di Detail Pembangunan Unit (Produksi)
        $unitShowRes = $this->actingAs($this->produksiUser)
            ->get(route('produksi.pembangunanUnit.show', $this->unitProses->id));
        $unitShowRes->assertStatus(200);
        $unitShowRes->assertSee('Vendor Listrik');
        $unitShowRes->assertSee('Vendor Kusen');
        $unitShowRes->assertSee('UD Kayu Jaya');

        // 12. Masuk ke Export Laporan Termin Excel
        $exportRes = $this->actingAs($this->produksiUser)
            ->get(route('produksi.pembangunanUnit.laporanTermin.export', $this->unitProses->id));
        $exportRes->assertStatus(200);

        $tmpFile = tempnam(sys_get_temp_dir(), 'termin_test_') . '.xlsx';
        file_put_contents($tmpFile, $exportRes->streamedContent());
        $spreadsheet = IOFactory::load($tmpFile);
        @unlink($tmpFile);
        $sheet = $spreadsheet->getActiveSheet();
        $rows = $sheet->toArray();
        $flatText = collect($rows)->flatten()->filter()->implode(' | ');

        $this->assertStringContainsString('4. PEKERJAAN VENDOR', $flatText);
        $this->assertStringContainsString('Vendor Listrik', $flatText);
        $this->assertStringContainsString('Vendor Kusen', $flatText);
        $this->assertStringContainsString('GRAND TOTAL REALISASI VENDOR', $flatText);
        $this->assertStringContainsString('3700000', str_replace([',', '.'], '', $flatText));
    }

    public function test_whatsapp_group_notifications_are_sent_on_submit_reject_resubmit_and_acc(): void
    {
        $_ENV['FONNTE_ID_ORDER_BARANG_ABM'] = '120363000000000000@g.us';
        $_SERVER['FONNTE_ID_ORDER_BARANG_ABM'] = '120363000000000000@g.us';
        putenv('FONNTE_ID_ORDER_BARANG_ABM=120363000000000000@g.us');

        $spy = new class extends \App\Services\NotificationGroupService {
            public array $sent = [];
            public function __construct() {}
            public function send(string $groupId, string $message): bool
            {
                $this->sent[] = [$groupId, $message];
                return true;
            }
        };
        $this->app->instance(\App\Services\NotificationGroupService::class, $spy);

        $storeRes = $this->actingAs($this->adminGudang)->postJson(route('gudang.pekerjaanVendor.store'), [
            'pembangunan_unit_id' => $this->unitProses->id,
            'pembangunan_unit_qc_id' => $this->qcReguler->id,
            'tanggal' => '2026-12-02',
            'items' => [
                ['pekerjaan' => 'Vendor Listrik', 'nama_vendor' => 'CV Listrik', 'nominal' => 1200000],
            ],
        ]);
        $storeRes->assertStatus(200);
        $orderId = $storeRes->json('order_id');

        $this->actingAs($this->spvLogistik)
            ->patch(route('gudang.pekerjaanVendor.tolak', $orderId), ['alasan_tolak' => 'Kurang lengkap'])
            ->assertRedirect();

        $this->actingAs($this->adminGudang)
            ->patch(route('gudang.pekerjaanVendor.resubmit', $orderId))
            ->assertRedirect();

        $this->actingAs($this->spvLogistik)
            ->patch(route('gudang.pekerjaanVendor.acc', $orderId))
            ->assertRedirect();

        $this->assertCount(4, $spy->sent);
        $this->assertSame('120363000000000000@g.us', $spy->sent[0][0]);
        $this->assertStringContainsString('MENUNGGU ACC SPV LOGISTIK & PENGADAAN', $spy->sent[0][1]);
        $this->assertStringContainsString('PENOLAKAN PEKERJAAN VENDOR', $spy->sent[1][1]);
        $this->assertStringContainsString('Kurang lengkap', $spy->sent[1][1]);
        $this->assertStringContainsString('PENGAJUAN ULANG PEKERJAAN VENDOR', $spy->sent[2][1]);
        $this->assertStringContainsString('ACC PEKERJAAN VENDOR', $spy->sent[3][1]);
    }

    public function test_sidebar_badge_counts_rejected_vendor_orders_for_admin_gudang(): void
    {
        $baselineDitolak = PembangunanUnitVendorOrder::where('status', 'ditolak')->count();
        $baselineDiproses = PembangunanUnitVendorOrder::where('status', 'diproses')->count();

        $extractBadge = function (string $html): ?int {
            if (preg_match('/Pekerjaan Vendor\s*<\/span>\s*<span[^>]*>\s*(\d+)\s*<\/span>/s', $html, $m)) {
                return (int) $m[1];
            }
            return null;
        };

        $storeRes = $this->actingAs($this->adminGudang)->postJson(route('gudang.pekerjaanVendor.store'), [
            'pembangunan_unit_id' => $this->unitProses->id,
            'pembangunan_unit_qc_id' => $this->qcReguler->id,
            'tanggal' => '2026-12-02',
            'items' => [
                ['pekerjaan' => 'Pekerjaan Badge Test', 'nama_vendor' => 'CV Test', 'nominal' => 500000],
            ],
        ]);
        $storeRes->assertStatus(200);
        $orderId = $storeRes->json('order_id');

        // Saat diproses: SPV bertambah 1, Admin Gudang tetap baseline ditolak
        $spvHtml = $this->actingAs($this->spvLogistik)
            ->get(route('gudang.pekerjaanVendor.index'))
            ->assertStatus(200)
            ->getContent();
        $this->assertSame($baselineDiproses + 1, $extractBadge($spvHtml));

        $adminHtml = $this->actingAs($this->adminGudang)
            ->get(route('gudang.pekerjaanVendor.index'))
            ->assertStatus(200)
            ->getContent();
        $this->assertSame($baselineDitolak > 0 ? $baselineDitolak : null, $extractBadge($adminHtml));

        // Setelah ditolak: Admin Gudang bertambah 1, SPV kembali ke baseline diproses
        $this->actingAs($this->spvLogistik)
            ->patch(route('gudang.pekerjaanVendor.tolak', $orderId), ['alasan_tolak' => 'Revisi nominal'])
            ->assertRedirect();

        $adminRejectedHtml = $this->actingAs($this->adminGudang)
            ->get(route('gudang.pekerjaanVendor.index'))
            ->assertStatus(200)
            ->assertSee('Pekerjaan Badge Test')
            ->assertViewHas('status', 'diproses_ditolak')
            ->getContent();
        $this->assertSame($baselineDitolak + 1, $extractBadge($adminRejectedHtml));

        $spvAfterRejectHtml = $this->actingAs($this->spvLogistik)
            ->get(route('gudang.pekerjaanVendor.index'))
            ->assertStatus(200)
            ->assertViewHas('status', 'diproses')
            ->getContent();
        $this->assertSame($baselineDiproses > 0 ? $baselineDiproses : null, $extractBadge($spvAfterRejectHtml));

        // Setelah diajukan ulang: Admin Gudang kembali ke baseline ditolak, status tetap tampil di diproses_ditolak
        $this->actingAs($this->adminGudang)
            ->patch(route('gudang.pekerjaanVendor.resubmit', $orderId))
            ->assertRedirect();

        $adminAfterResubmitHtml = $this->actingAs($this->adminGudang)
            ->get(route('gudang.pekerjaanVendor.index'))
            ->assertStatus(200)
            ->assertSee('Pekerjaan Badge Test')
            ->getContent();
        $this->assertSame($baselineDitolak > 0 ? $baselineDitolak : null, $extractBadge($adminAfterResubmitHtml));

        // Setelah di-ACC (selesai): tidak tampil di default filter diproses_ditolak milik Admin Gudang
        $this->actingAs($this->spvLogistik)
            ->patch(route('gudang.pekerjaanVendor.acc', $orderId))
            ->assertRedirect();

        $this->actingAs($this->adminGudang)
            ->get(route('gudang.pekerjaanVendor.index'))
            ->assertStatus(200)
            ->assertDontSee('Pekerjaan Badge Test');
    }
}
