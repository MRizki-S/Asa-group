<?php

namespace Tests\Feature;

use App\Models\LegalSertifikat;
use App\Models\LegalSertifikatHistory;
use App\Models\Ubs;
use App\Models\User;
use Database\Seeders\Permissions\LegalPermissionSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use LogicException;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class LegalSertifikatTest extends TestCase
{
    use DatabaseTransactions;

    protected $connectionsToTransact = ['mysql'];

    protected User $superadminUser;
    protected User $legalUser;
    protected User $kprUser;
    protected Ubs $ubsAdl;
    protected Ubs $ubsLhr;

    protected function setUp(): void
    {
        unset($_ENV['DB_CONNECTION'], $_SERVER['DB_CONNECTION'], $_ENV['DB_DATABASE'], $_SERVER['DB_DATABASE']);
        putenv('DB_CONNECTION');
        putenv('DB_DATABASE');
        parent::setUp();

        $this->seed(LegalPermissionSeeder::class);
        app()->make(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->ubsAdl = Ubs::where('kode_ubs', 'ADL')->firstOrFail();
        $this->ubsLhr = Ubs::where('kode_ubs', 'LHR')->firstOrFail();

        $this->superadminUser = User::create([
            'nama_lengkap' => 'Test Superadmin',
            'username' => 'test_superadmin_' . uniqid(),
            'no_hp' => '081200000000',
            'password' => Hash::make('password'),
            'is_global' => 1,
        ]);
        if ($superadminRole = Role::where('name', 'Superadmin')->first()) {
            $this->superadminUser->assignRole($superadminRole);
        }

        $this->legalUser = User::create([
            'nama_lengkap' => 'Test Staf Legal',
            'username' => 'test_legal_' . uniqid(),
            'no_hp' => '081200001111',
            'password' => Hash::make('password'),
            'is_global' => 1,
        ]);
        $this->legalUser->givePermissionTo([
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
            'legal.order-sertifikat.read',
            'legal.order-sertifikat.create',
            'legal.order-sertifikat.edit-order',
            'legal.order-sertifikat.cancel',
            'legal.order-sertifikat.konfirmasi-proses',
        ]);

        $this->kprUser = User::create([
            'nama_lengkap' => 'Test Staf KPR',
            'username' => 'test_kpr_' . uniqid(),
            'no_hp' => '081200002222',
            'password' => Hash::make('password'),
            'is_global' => 0,
        ]);
        $this->kprUser->givePermissionTo([
            'legal.sertifikat.read',
            'legal.sertifikat.dashboard',
            'legal.sertifikat.history',
            'legal.sertifikat.export',
            'legal.order-sertifikat.read',
            'legal.order-sertifikat.create',
            'legal.order-sertifikat.edit-order',
            'legal.order-sertifikat.cancel',
        ]);
    }

    public function test_index_menampilkan_summary_dan_filter_mode_legal_maupun_kpr(): void
    {
        LegalSertifikat::create([
            'ubs_id' => $this->ubsAdl->id,
            'jenis_sertifikat' => LegalSertifikat::JENIS_BLOK,
            'nama_sertifikat' => 'TEST-ADL-BLOK-01',
            'nomor_hgb_nibel' => 'SHGB No. 1887',
            'status_sertif' => LegalSertifikat::STATUS_AGUNAN,
            'luas_bidang' => '72 m2',
            'status_penjualan' => LegalSertifikat::PENJUALAN_BELUM_TERJUAL,
            'keterangan' => 'BPR WILIS',
            'status_tebus' => LegalSertifikat::TEBUS_BELUM_DITEBUS,
        ]);

        LegalSertifikat::create([
            'ubs_id' => $this->ubsLhr->id,
            'jenis_sertifikat' => LegalSertifikat::JENIS_LAINNYA,
            'nama_sertifikat' => 'Fasum Jalan Utama',
            'nomor_hgb_nibel' => 'SHGB No. 9901',
            'status_sertif' => LegalSertifikat::STATUS_READY,
            'luas_bidang' => '120 m2',
            'status_penjualan' => LegalSertifikat::PENJUALAN_TIDAK_DIJUAL,
            'keterangan' => 'Brangkas Resmi (Owner)',
            'status_pengambilan' => LegalSertifikat::PENGAMBILAN_BELUM_DIAMBIL,
        ]);

        // Mode Legal default langsung memilih Asa Dreamland (ADL), tanpa opsi "Semua Perumahan"
        $responseLegal = $this->actingAs($this->legalUser)->get(route('legal.sertifikat.index', [
            'per_page' => 'semua',
        ]));
        $responseLegal->assertOk();
        $responseLegal->assertViewHas('filters', fn ($f) => (string) $f['ubs_id'] === (string) $this->ubsAdl->id);
        $responseLegal->assertSee('TEST-ADL-BLOK-01');
        $responseLegal->assertDontSee('Fasum Jalan Utama');
        $responseLegal->assertDontSee('Semua Perumahan');

        // Saat pilih Lembah Hijau Residence (LHR), data LHR tampil
        $responseLhr = $this->actingAs($this->legalUser)->get(route('legal.sertifikat.index', [
            'ubs_id' => $this->ubsLhr->id,
            'per_page' => 'semua',
        ]));
        $responseLhr->assertOk();
        $responseLhr->assertSee('Fasum Jalan Utama');
        $responseLhr->assertDontSee('TEST-ADL-BLOK-01');

        // Mode simulasi KPR (khusus Superadmin) menampilkan baris Lain-lain sebagai unavailable saat filter jenis kosong
        $responseKpr = $this->actingAs($this->superadminUser)->get(route('legal.sertifikat.index', [
            'mode' => 'kpr',
            'ubs_id' => $this->ubsLhr->id,
            'jenis_sertifikat' => '',
            'per_page' => 'semua',
        ]));
        $responseKpr->assertOk();
        $responseKpr->assertSee('Fasum Jalan Utama');
        $responseKpr->assertSee('Unavailable');

        // User KPR tanpa legal.sertifikat.view-all otomatis mendapat Tampilan KPR tanpa param mode
        $responseKprAuto = $this->actingAs($this->kprUser)->get(route('legal.sertifikat.index', [
            'ubs_id' => $this->ubsLhr->id,
            'jenis_sertifikat' => '',
            'per_page' => 'semua',
        ]));
        $responseKprAuto->assertOk();
        $responseKprAuto->assertSee('Tampilan KPR');
        $responseKprAuto->assertSee('Unavailable');
        $responseKprAuto->assertDontSee('Simulasi KPR');

        // Pilihan per_page (25 / 50 / 100 / semua) tetap menggunakan LengthAwarePaginator
        $resPerPage50 = $this->actingAs($this->legalUser)->get(route('legal.sertifikat.index', [
            'ubs_id' => $this->ubsAdl->id,
            'per_page' => '50',
        ]));
        $resPerPage50->assertOk();
        $this->assertSame(50, $resPerPage50->viewData('sertifikats')->perPage());

        $resPerPageAll = $this->actingAs($this->legalUser)->get(route('legal.sertifikat.index', [
            'ubs_id' => $this->ubsAdl->id,
            'per_page' => 'semua',
        ]));
        $resPerPageAll->assertOk();
        $allPaginator = $resPerPageAll->viewData('sertifikats');
        $this->assertSame($allPaginator->total(), $allPaginator->count());
    }

    public function test_store_update_dan_destroy_mencatat_history_permanen(): void
    {
        // 1. Store baru (Agunan)
        $storeRes = $this->actingAs($this->legalUser)->post(route('legal.sertifikat.store'), [
            'ubs_id' => $this->ubsAdl->id,
            'jenis_sertifikat' => LegalSertifikat::JENIS_BLOK,
            'nama_sertifikat' => 'C-01-TEST',
            'nomor_hgb_nibel' => 'SHGB No. 1842',
            'status_sertif' => LegalSertifikat::STATUS_AGUNAN,
            'luas_bidang' => '72 m2',
            'status_penjualan' => LegalSertifikat::PENJUALAN_BELUM_TERJUAL,
            'keterangan' => 'BPR WILIS',
            'status_tebus' => LegalSertifikat::TEBUS_BELUM_DITEBUS,
            'status_pengambilan' => LegalSertifikat::PENGAMBILAN_BELUM_DIAMBIL, // harus ternormalisasi null
        ]);
        $storeRes->assertRedirect();

        $sertifikat = LegalSertifikat::where('nama_sertifikat', 'C-01-TEST')->firstOrFail();
        $this->assertNull($sertifikat->status_pengambilan);
        $this->assertSame(LegalSertifikat::TEBUS_BELUM_DITEBUS, $sertifikat->status_tebus);

        $this->assertDatabaseHas('legal_sertifikat_histories', [
            'sertifikat_id' => $sertifikat->id,
            'jenis_aksi' => LegalSertifikatHistory::AKSI_CREATE,
            'status_sertif_baru' => LegalSertifikat::STATUS_AGUNAN,
            'status_tebus_baru' => LegalSertifikat::TEBUS_BELUM_DITEBUS,
        ]);

        // 2. Edit JSON endpoint
        $editRes = $this->actingAs($this->legalUser)->getJson(route('legal.sertifikat.edit', $sertifikat->id));
        $editRes->assertOk()->assertJsonFragment(['nama_sertifikat' => 'C-01-TEST']);

        // 3. Update Agunan -> Ready (status_tebus harus jadi null, status_pengambilan terisi)
        $updateStatusRes = $this->actingAs($this->legalUser)->put(route('legal.sertifikat.update', $sertifikat->id), [
            'ubs_id' => $this->ubsAdl->id,
            'jenis_sertifikat' => LegalSertifikat::JENIS_BLOK,
            'nama_sertifikat' => 'C-01-TEST',
            'nomor_hgb_nibel' => 'SHGB No. 1842',
            'status_sertif' => LegalSertifikat::STATUS_READY,
            'luas_bidang' => '72 m2',
            'status_penjualan' => LegalSertifikat::PENJUALAN_KPR,
            'keterangan' => 'Brangkas Resmi (Owner)',
            'status_tebus' => LegalSertifikat::TEBUS_SUDAH_DITEBUS,
            'status_pengambilan' => LegalSertifikat::PENGAMBILAN_BELUM_DIAMBIL,
        ]);
        $updateStatusRes->assertRedirect();

        $sertifikat->refresh();
        $this->assertSame(LegalSertifikat::STATUS_READY, $sertifikat->status_sertif);
        $this->assertNull($sertifikat->status_tebus);
        $this->assertSame(LegalSertifikat::PENGAMBILAN_BELUM_DIAMBIL, $sertifikat->status_pengambilan);

        $this->assertDatabaseHas('legal_sertifikat_histories', [
            'sertifikat_id' => $sertifikat->id,
            'jenis_aksi' => LegalSertifikatHistory::AKSI_UPDATE,
            'status_sertif_lama' => LegalSertifikat::STATUS_AGUNAN,
            'status_sertif_baru' => LegalSertifikat::STATUS_READY,
            'status_pengambilan_baru' => LegalSertifikat::PENGAMBILAN_BELUM_DIAMBIL,
        ]);

        // 4. Update hanya keterangan -> tetap tercatat penuh
        $this->actingAs($this->legalUser)->put(route('legal.sertifikat.update', $sertifikat->id), [
            'ubs_id' => $this->ubsAdl->id,
            'jenis_sertifikat' => LegalSertifikat::JENIS_BLOK,
            'nama_sertifikat' => 'C-01-TEST',
            'nomor_hgb_nibel' => 'SHGB No. 1842',
            'status_sertif' => LegalSertifikat::STATUS_READY,
            'luas_bidang' => '72 m2',
            'status_penjualan' => LegalSertifikat::PENJUALAN_KPR,
            'keterangan' => 'Disimpan Notaris',
            'status_pengambilan' => LegalSertifikat::PENGAMBILAN_BELUM_DIAMBIL,
        ])->assertRedirect();

        $this->assertSame(3, LegalSertifikatHistory::where('sertifikat_id', $sertifikat->id)->count());

        // 4b. Detail riwayat menampilkan alur status dan perubahan keterangan
        $showRes = $this->actingAs($this->legalUser)->get(route('legal.sertifikat.show', $sertifikat->id));
        $showRes->assertOk();
        $showRes->assertSee('C-01-TEST');
        $showRes->assertSee('Agunan');
        $showRes->assertSee('Ready');
        $showRes->assertSee('Disimpan Notaris');

        // 5. Destroy (soft delete) tetap mempertahankan seluruh riwayat dan menambah log delete
        $this->actingAs($this->legalUser)->delete(route('legal.sertifikat.destroy', $sertifikat->id))
            ->assertRedirect();

        $this->assertSoftDeleted('legal_sertifikat', ['id' => $sertifikat->id]);
        $this->assertSame(4, LegalSertifikatHistory::where('sertifikat_id', $sertifikat->id)->count());

        // 5b. Arsip terhapus & detail sertifikat yang sudah dihapus tetap bisa dilihat riwayatnya
        $arsipRes = $this->actingAs($this->legalUser)->get(route('legal.sertifikat.arsip'));
        $arsipRes->assertOk()->assertSee('C-01-TEST');

        $showDeletedRes = $this->actingAs($this->legalUser)->get(route('legal.sertifikat.show', $sertifikat->id));
        $showDeletedRes->assertOk()->assertSee('Catatan Terhapus');

        // 6. History tidak dapat diubah atau dihapus
        $history = LegalSertifikatHistory::where('sertifikat_id', $sertifikat->id)->firstOrFail();
        $this->expectException(LogicException::class);
        $history->delete();
    }

    public function test_kpr_tetap_bisa_melihat_detail_riwayat_baris_lainnya(): void
    {
        $lainnya = LegalSertifikat::create([
            'ubs_id' => $this->ubsAdl->id,
            'jenis_sertifikat' => LegalSertifikat::JENIS_LAINNYA,
            'nama_sertifikat' => 'Kavling Sisa Blok Z',
            'nomor_hgb_nibel' => 'SHGB No. 777',
            'status_sertif' => LegalSertifikat::STATUS_PROSES_BPN,
            'luas_bidang' => '45 m2',
            'status_penjualan' => LegalSertifikat::PENJUALAN_TIDAK_DIJUAL,
            'keterangan' => 'Pemecahan BPN',
        ]);
        $lainnya->recordHistory(LegalSertifikatHistory::AKSI_CREATE, [], null, $this->legalUser->id);

        $res = $this->actingAs($this->kprUser)->get(route('legal.sertifikat.show', $lainnya->id));
        $res->assertOk();
        $res->assertSee('Kavling Sisa Blok Z');
        $res->assertSee('Proses BPN');
    }

    public function test_export_excel_mengikuti_filter_aktif_dan_template_import_terisi_id_perumahan(): void
    {
        LegalSertifikat::create([
            'ubs_id' => $this->ubsAdl->id,
            'jenis_sertifikat' => LegalSertifikat::JENIS_BLOK,
            'nama_sertifikat' => 'EXP-BLOK-01',
            'nomor_hgb_nibel' => 'SHGB No. 5001',
            'status_sertif' => LegalSertifikat::STATUS_READY,
            'luas_bidang' => '72 m2',
            'status_penjualan' => LegalSertifikat::PENJUALAN_KPR,
            'keterangan' => 'Brangkas Resmi',
            'status_pengambilan' => LegalSertifikat::PENGAMBILAN_BELUM_DIAMBIL,
        ]);

        LegalSertifikat::create([
            'ubs_id' => $this->ubsAdl->id,
            'jenis_sertifikat' => LegalSertifikat::JENIS_LAINNYA,
            'nama_sertifikat' => 'EXP-FASUM-01',
            'nomor_hgb_nibel' => 'SHGB No. 5002',
            'status_sertif' => LegalSertifikat::STATUS_AGUNAN,
            'luas_bidang' => '50 m2',
            'status_penjualan' => LegalSertifikat::PENJUALAN_TIDAK_DIJUAL,
            'keterangan' => 'BPR WILIS',
            'status_tebus' => LegalSertifikat::TEBUS_BELUM_DITEBUS,
        ]);

        // 1. Export dengan filter jenis = blok -> hanya EXP-BLOK-01 yang ter-export
        $exportRes = $this->actingAs($this->legalUser)->get(route('legal.sertifikat.export', [
            'ubs_id' => $this->ubsAdl->id,
            'jenis_sertifikat' => LegalSertifikat::JENIS_BLOK,
        ]));
        $exportRes->assertOk();

        $exportFile = $exportRes->getFile()->getPathname();
        $spreadsheet = IOFactory::load($exportFile);
        $sheet = $spreadsheet->getActiveSheet();

        $this->assertSame('DAFTAR SIRKULASI & POSISI SERTIFIKAT', $sheet->getCell('A1')->getValue());
        $this->assertSame('Blok / Nama Sertifikat', $sheet->getCell('C6')->getValue());

        $exportedNames = [];
        for ($r = 7; $r <= $sheet->getHighestRow(); $r++) {
            $exportedNames[] = $sheet->getCell("C{$r}")->getValue();
        }
        $this->assertContains('EXP-BLOK-01', $exportedNames);
        $this->assertNotContains('EXP-FASUM-01', $exportedNames);

        // 1b. Cek pewarnaan sel Status Sertip & Status Tebus pada export
        LegalSertifikat::create([
            'ubs_id' => $this->ubsLhr->id,
            'jenis_sertifikat' => LegalSertifikat::JENIS_BLOK,
            'nama_sertifikat' => 'CLR-READY',
            'status_sertif' => LegalSertifikat::STATUS_READY,
            'status_pengambilan' => LegalSertifikat::PENGAMBILAN_BELUM_DIAMBIL,
        ]);
        LegalSertifikat::create([
            'ubs_id' => $this->ubsLhr->id,
            'jenis_sertifikat' => LegalSertifikat::JENIS_BLOK,
            'nama_sertifikat' => 'CLR-AGUNAN-BELUM',
            'status_sertif' => LegalSertifikat::STATUS_AGUNAN,
            'status_tebus' => LegalSertifikat::TEBUS_BELUM_DITEBUS,
        ]);
        LegalSertifikat::create([
            'ubs_id' => $this->ubsLhr->id,
            'jenis_sertifikat' => LegalSertifikat::JENIS_BLOK,
            'nama_sertifikat' => 'CLR-AGUNAN-PROSES',
            'status_sertif' => LegalSertifikat::STATUS_AGUNAN,
            'status_tebus' => LegalSertifikat::TEBUS_PROSES_TEBUS,
        ]);
        LegalSertifikat::create([
            'ubs_id' => $this->ubsLhr->id,
            'jenis_sertifikat' => LegalSertifikat::JENIS_BLOK,
            'nama_sertifikat' => 'CLR-AGUNAN-SUDAH',
            'status_sertif' => LegalSertifikat::STATUS_AGUNAN,
            'status_tebus' => LegalSertifikat::TEBUS_SUDAH_DITEBUS,
        ]);

        $colorExportRes = $this->actingAs($this->legalUser)->get(route('legal.sertifikat.export', [
            'ubs_id' => $this->ubsLhr->id,
            'search' => 'CLR-',
        ]));
        $colorExportRes->assertOk();
        $colorSheet = IOFactory::load($colorExportRes->getFile()->getPathname())->getActiveSheet();

        $rowByName = [];
        for ($r = 7; $r <= $colorSheet->getHighestRow(); $r++) {
            $rowByName[$colorSheet->getCell("C{$r}")->getValue()] = $r;
        }

        $rReady = $rowByName['CLR-READY'];
        $this->assertTrue($colorSheet->getStyle("E{$rReady}")->getFont()->getBold());
        $this->assertSame('15803D', $colorSheet->getStyle("E{$rReady}")->getFont()->getColor()->getRGB());
        $this->assertSame('DCFCE7', $colorSheet->getStyle("E{$rReady}")->getFill()->getStartColor()->getRGB());
        $this->assertFalse($colorSheet->getStyle("I{$rReady}")->getFont()->getBold());

        $rBelum = $rowByName['CLR-AGUNAN-BELUM'];
        $this->assertTrue($colorSheet->getStyle("E{$rBelum}")->getFont()->getBold());
        $this->assertSame('B45309', $colorSheet->getStyle("E{$rBelum}")->getFont()->getColor()->getRGB());
        $this->assertSame('FEF9C3', $colorSheet->getStyle("E{$rBelum}")->getFill()->getStartColor()->getRGB());
        $this->assertTrue($colorSheet->getStyle("I{$rBelum}")->getFont()->getBold());
        $this->assertSame('B91C1C', $colorSheet->getStyle("I{$rBelum}")->getFont()->getColor()->getRGB());
        $this->assertSame('FEE2E2', $colorSheet->getStyle("I{$rBelum}")->getFill()->getStartColor()->getRGB());

        $rProses = $rowByName['CLR-AGUNAN-PROSES'];
        $this->assertTrue($colorSheet->getStyle("I{$rProses}")->getFont()->getBold());
        $this->assertSame('1D4ED8', $colorSheet->getStyle("I{$rProses}")->getFont()->getColor()->getRGB());
        $this->assertSame('DBEAFE', $colorSheet->getStyle("I{$rProses}")->getFill()->getStartColor()->getRGB());

        $rSudah = $rowByName['CLR-AGUNAN-SUDAH'];
        $this->assertTrue($colorSheet->getStyle("I{$rSudah}")->getFont()->getBold());
        $this->assertSame('15803D', $colorSheet->getStyle("I{$rSudah}")->getFont()->getColor()->getRGB());
        $this->assertSame('DCFCE7', $colorSheet->getStyle("I{$rSudah}")->getFill()->getStartColor()->getRGB());

        // 2. Halaman UI Import tampil cleanly
        $importPageRes = $this->actingAs($this->legalUser)->get(route('legal.sertifikat.import', [
            'ubs_id' => $this->ubsLhr->id,
        ]));
        $importPageRes->assertOk();
        $importPageRes->assertSee('Import Data Sirkulasi');
        $importPageRes->assertSee('Download Template Excel');

        // 3. Download Template Excel terisi ID Perumahan sesuai pilihan (LHR) di sel B2
        $templateRes = $this->actingAs($this->legalUser)->get(route('legal.sertifikat.import.template', [
            'ubs_id' => $this->ubsLhr->id,
        ]));
        $templateRes->assertOk();

        $templateFile = $templateRes->getFile()->getPathname();
        $templateSpreadsheet = IOFactory::load($templateFile);
        $templateSheet = $templateSpreadsheet->getSheetByName('Template Import');

        $this->assertNotNull($templateSheet);
        $this->assertEquals($this->ubsLhr->id, $templateSheet->getCell('B2')->getValue());
        $this->assertSame('Blok / Nama Sertifikat', $templateSheet->getCell('B5')->getValue());
    }

    public function test_proses_bpn_dapat_menyimpan_status_penjualan_dan_kolom_opsional_kosong(): void
    {
        $res = $this->actingAs($this->legalUser)->post(route('legal.sertifikat.store'), [
            'ubs_id' => $this->ubsAdl->id,
            'jenis_sertifikat' => LegalSertifikat::JENIS_BLOK,
            'nama_sertifikat' => 'M-27',
            'nomor_hgb_nibel' => 'BELUM TERBIT (PROSES PENATAAN)',
            'status_sertif' => LegalSertifikat::STATUS_PROSES_BPN,
            'luas_bidang' => '',
            'status_penjualan' => '',
            'keterangan' => '',
            'status_tebus' => '',
        ]);
        $res->assertRedirect();
        $res->assertSessionHasNoErrors();

        $sertifikat = LegalSertifikat::where('nama_sertifikat', 'M-27')->firstOrFail();
        $this->assertNull($sertifikat->luas_bidang);
        $this->assertNull($sertifikat->status_penjualan);
        $this->assertNull($sertifikat->keterangan);
        $this->assertNull($sertifikat->status_tebus);
        $this->assertNull($sertifikat->status_pengambilan);

        $indexRes = $this->actingAs($this->legalUser)->get(route('legal.sertifikat.index', [
            'ubs_id' => $this->ubsAdl->id,
            'status_penjualan' => 'kosong',
            'search' => 'M-27',
        ]));
        $indexRes->assertOk()->assertSee('M-27');

        $showRes = $this->actingAs($this->legalUser)->get(route('legal.sertifikat.show', $sertifikat->id));
        $showRes->assertOk()->assertSee('BELUM TERBIT (PROSES PENATAAN)');
    }

    public function test_import_preview_validasi_duplikat_hgb_dan_simpan_ke_master(): void
    {
        // Data eksisting untuk uji duplikat Nomor HGB
        LegalSertifikat::create([
            'ubs_id' => $this->ubsAdl->id,
            'jenis_sertifikat' => LegalSertifikat::JENIS_BLOK,
            'nama_sertifikat' => 'EXISTING-01',
            'nomor_hgb_nibel' => 'SHGB No. 9001',
            'status_sertif' => LegalSertifikat::STATUS_READY,
            'status_pengambilan' => LegalSertifikat::PENGAMBILAN_BELUM_DIAMBIL,
        ]);

        // 1. File valid: nama Lain-lain kembar diperbolehkan, placeholder BELUM TERBIT kembar diperbolehkan, status_penjualan kosong diperbolehkan
        $validFile = $this->createImportExcelFile($this->ubsAdl->id, [
            ['Lain-lain', 'Kavling Sisa', 'SHGB No. 9101', 'Ready', '21 m2', 'Tidak Dijual', 'Brangkas Resmi', 'Belum Diambil'],
            ['Lain-lain', 'Kavling Sisa', 'SHGB No. 9102', 'Agunan', '18 m2', 'Belum Terjual', 'BPR WILIS', 'Belum Tebus'],
            ['Blok', 'M-27', 'BELUM TERBIT (PROSES PENATAAN)', 'Proses BPN', '', '', '', ''],
            ['Blok', 'M-28', 'BELUM TERBIT (PROSES PENATAAN)', 'Proses BPN', '', '', '', ''],
        ]);

        $previewRes = $this->actingAs($this->legalUser)->postJson(route('legal.sertifikat.import.preview'), [
            'ubs_id' => $this->ubsAdl->id,
            'file' => $validFile,
        ]);

        $previewRes->assertOk()
            ->assertJsonPath('summary.total', 4)
            ->assertJsonPath('summary.valid', 4)
            ->assertJsonPath('summary.error', 0)
            ->assertJsonPath('summary.duplicate_hgb', 0);

        $token = $previewRes->json('token');
        $this->assertNotEmpty($token);

        // 2. Simpan hasil preview ke master + tercatat history import
        $saveRes = $this->actingAs($this->legalUser)->post(route('legal.sertifikat.import.store'), [
            'import_token' => $token,
        ]);
        $saveRes->assertRedirect(route('legal.sertifikat.index', ['ubs_id' => $this->ubsAdl->id]));
        $saveRes->assertSessionHas('success');

        $importedSertif = LegalSertifikat::where('nomor_hgb_nibel', 'SHGB No. 9102')->firstOrFail();
        $this->assertSame(LegalSertifikat::TEBUS_BELUM_DITEBUS, $importedSertif->status_tebus);
        $this->assertDatabaseHas('legal_sertifikat_histories', [
            'sertifikat_id' => $importedSertif->id,
            'jenis_aksi' => LegalSertifikatHistory::AKSI_IMPORT,
        ]);

        $m28 = LegalSertifikat::where('nama_sertifikat', 'M-28')->firstOrFail();
        $this->assertNull($m28->status_penjualan);

        // 3. File dengan duplikat Nomor HGB (vs DB & antar baris) -> terdeteksi error & token null
        $dupFile = $this->createImportExcelFile($this->ubsAdl->id, [
            ['Blok', 'DUP-01', 'SHGB No. 9001', 'Agunan', '72 m2', 'Belum Terjual', 'BPR WILIS', 'Belum Ditebus'],
            ['Blok', 'DUP-02', 'SHGB No. 9200', 'Ready', '72 m2', 'Belum Terjual', 'Brangkas', 'Belum Diambil'],
            ['Blok', 'DUP-03', 'shgb no. 9200', 'Ready', '72 m2', 'Belum Terjual', 'Brangkas', 'Belum Diambil'],
        ]);

        $dupRes = $this->actingAs($this->legalUser)->postJson(route('legal.sertifikat.import.preview'), [
            'ubs_id' => $this->ubsAdl->id,
            'file' => $dupFile,
        ]);

        $dupRes->assertOk()
            ->assertJsonPath('summary.total', 3)
            ->assertJsonPath('summary.valid', 1)
            ->assertJsonPath('summary.error', 2)
            ->assertJsonPath('summary.duplicate_hgb', 2)
            ->assertJsonPath('token', null);

        // 4. File milik perumahan lain (LHR di sel B2 padahal pilih ADL) -> ditolak 422
        $wrongUbsFile = $this->createImportExcelFile($this->ubsLhr->id, [
            ['Blok', 'LHR-01', 'SHGB No. 9300', 'Ready', '72 m2', 'Belum Terjual', '', 'Belum Diambil'],
        ]);

        $wrongUbsRes = $this->actingAs($this->legalUser)->postJson(route('legal.sertifikat.import.preview'), [
            'ubs_id' => $this->ubsAdl->id,
            'file' => $wrongUbsFile,
        ]);
        $wrongUbsRes->assertStatus(422);
    }

    /**
     * @param  array<int, array<int, string>>  $rows
     */
    private function createImportExcelFile(int $ubsId, array $rows): UploadedFile
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Template Import');
        $sheet->setCellValue('B2', $ubsId);

        $headers = [
            'Jenis Sertifikat',
            'Blok / Nama Sertifikat',
            'Nomor HGB / NIBEL',
            'Status Sertip',
            'Luas Bidang',
            'Status Penjualan',
            'Keterangan',
            'Status Tebus / Ambil',
        ];
        foreach ($headers as $colIdx => $header) {
            $sheet->setCellValue([$colIdx + 1, 5], $header);
        }

        foreach ($rows as $rowOffset => $rowData) {
            $rowNum = 6 + $rowOffset;
            foreach ($rowData as $colIdx => $val) {
                $sheet->setCellValue([$colIdx + 1, $rowNum], $val);
            }
        }

        $tmpPath = tempnam(sys_get_temp_dir(), 'legal_imp_') . '.xlsx';
        $writer = new Xlsx($spreadsheet);
        $writer->save($tmpPath);

        return new UploadedFile(
            $tmpPath,
            'template-test.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );
    }

    public function test_arsipkan_dan_keluarkan_dari_arsip_mengatur_tampilan_aktif_dan_kpr(): void
    {
        $sertif = LegalSertifikat::create([
            'ubs_id' => $this->ubsAdl->id,
            'jenis_sertifikat' => LegalSertifikat::JENIS_BLOK,
            'nama_sertifikat' => 'ARCHIVE-BLOK-01',
            'nomor_hgb_nibel' => 'SHGB No. 8888',
            'status_sertif' => LegalSertifikat::STATUS_READY,
            'luas_bidang' => '72 m2',
            'status_penjualan' => LegalSertifikat::PENJUALAN_KPR,
            'status_pengambilan' => LegalSertifikat::PENGAMBILAN_SUDAH_DITERIMA,
        ]);
        $sertif->recordHistory(LegalSertifikatHistory::AKSI_CREATE, [], null, $this->legalUser->id);

        // 1. Arsipkan sertifikat
        $this->actingAs($this->legalUser)
            ->patch(route('legal.sertifikat.archive', $sertif->id))
            ->assertRedirect();

        $sertif->refresh();
        $this->assertNotNull($sertif->archived_at);
        $this->assertDatabaseHas('legal_sertifikat_histories', [
            'sertifikat_id' => $sertif->id,
            'jenis_aksi' => LegalSertifikatHistory::AKSI_ARCHIVE,
        ]);

        // Tidak tampil di daftar aktif Legal maupun mode KPR
        $this->actingAs($this->legalUser)
            ->get(route('legal.sertifikat.index', ['ubs_id' => $this->ubsAdl->id, 'search' => 'ARCHIVE-BLOK-01']))
            ->assertOk()
            ->assertViewHas('sertifikats', fn ($list) => ! $list->contains('id', $sertif->id));

        $this->actingAs($this->kprUser)
            ->get(route('legal.sertifikat.index', ['ubs_id' => $this->ubsAdl->id, 'search' => 'ARCHIVE-BLOK-01']))
            ->assertOk()
            ->assertViewHas('sertifikats', fn ($list) => ! $list->contains('id', $sertif->id));

        // Tampil di menu halaman Sertifikat Diarsipkan & detail menampilkan status arsip
        $this->actingAs($this->legalUser)
            ->get(route('legal.sertifikat.diarsipkan', ['ubs_id' => $this->ubsAdl->id]))
            ->assertOk()
            ->assertSee('ARCHIVE-BLOK-01');

        $this->actingAs($this->legalUser)
            ->get(route('legal.sertifikat.show', $sertif->id))
            ->assertOk()
            ->assertSee('Status Diarsipkan');

        // 2. Keluarkan dari arsip (unarchive)
        $this->actingAs($this->legalUser)
            ->patch(route('legal.sertifikat.unarchive', $sertif->id))
            ->assertRedirect();

        $sertif->refresh();
        $this->assertNull($sertif->archived_at);
        $this->assertDatabaseHas('legal_sertifikat_histories', [
            'sertifikat_id' => $sertif->id,
            'jenis_aksi' => LegalSertifikatHistory::AKSI_UNARCHIVE,
        ]);

        // Muncul kembali di daftar aktif Legal & KPR, dan hilang dari daftar diarsipkan
        $this->actingAs($this->kprUser)
            ->get(route('legal.sertifikat.index', ['ubs_id' => $this->ubsAdl->id, 'search' => 'ARCHIVE-BLOK-01']))
            ->assertOk()
            ->assertViewHas('sertifikats', fn ($list) => $list->contains('id', $sertif->id));

        $this->actingAs($this->legalUser)
            ->get(route('legal.sertifikat.diarsipkan', ['ubs_id' => $this->ubsAdl->id]))
            ->assertOk()
            ->assertDontSee('ARCHIVE-BLOK-01');
    }

    public function test_dashboard_menampilkan_rekapitulasi_status_penjualan_dan_tebus(): void
    {
        $baselineRes = $this->actingAs($this->legalUser)
            ->get(route('legal.sertifikat.dashboard', ['ubs_id' => $this->ubsLhr->id]))
            ->assertOk();

        $baseSertif = collect($baselineRes->viewData('rekapStatusSertif')['rows'])->pluck('count', 'key');
        $basePenjualan = collect($baselineRes->viewData('rekapPenjualan')['rows'])->pluck('count', 'key');
        $baseTebus = collect($baselineRes->viewData('rekapTebus')['rows'])->pluck('count', 'key');

        LegalSertifikat::create([
            'ubs_id' => $this->ubsLhr->id,
            'jenis_sertifikat' => LegalSertifikat::JENIS_BLOK,
            'nama_sertifikat' => 'DASH-R1',
            'status_sertif' => LegalSertifikat::STATUS_READY,
            'status_penjualan' => LegalSertifikat::PENJUALAN_KPR,
            'status_pengambilan' => LegalSertifikat::PENGAMBILAN_BELUM_DIAMBIL,
        ]);

        LegalSertifikat::create([
            'ubs_id' => $this->ubsLhr->id,
            'jenis_sertifikat' => LegalSertifikat::JENIS_BLOK,
            'nama_sertifikat' => 'DASH-A1',
            'status_sertif' => LegalSertifikat::STATUS_AGUNAN,
            'status_penjualan' => LegalSertifikat::PENJUALAN_BELUM_TERJUAL,
            'status_tebus' => LegalSertifikat::TEBUS_PROSES_TEBUS,
        ]);

        LegalSertifikat::create([
            'ubs_id' => $this->ubsLhr->id,
            'jenis_sertifikat' => LegalSertifikat::JENIS_BLOK,
            'nama_sertifikat' => 'DASH-BPN',
            'status_sertif' => LegalSertifikat::STATUS_PROSES_BPN,
            'status_penjualan' => LegalSertifikat::PENJUALAN_CASH_BERTAHAP,
        ]);

        // Lain-lain tidak terhitung pada default filter Unit (Blok)
        LegalSertifikat::create([
            'ubs_id' => $this->ubsLhr->id,
            'jenis_sertifikat' => LegalSertifikat::JENIS_LAINNYA,
            'nama_sertifikat' => 'DASH-FASUM',
            'status_sertif' => LegalSertifikat::STATUS_AGUNAN,
            'status_tebus' => LegalSertifikat::TEBUS_SUDAH_DITEBUS,
        ]);

        $res = $this->actingAs($this->legalUser)
            ->get(route('legal.sertifikat.dashboard', ['ubs_id' => $this->ubsLhr->id]))
            ->assertOk()
            ->assertSee('Rekapitulasi Posisi Sertifikat, Penjualan &amp; Status Tebus', false)
            ->assertSee('Proporsi Status Sertipikat')
            ->assertSee('Rekap Status Penjualan')
            ->assertSee('Rekap Status Tebus')
            ->assertDontSee('Simulasi KPR')
            ->assertDontSee('Non-Agunan');

        // Filter jenis_sertifikat=semua ikut menghitung data Lain-lain
        $resSemua = $this->actingAs($this->kprUser)
            ->get(route('legal.sertifikat.dashboard', [
                'ubs_id' => $this->ubsLhr->id,
                'jenis_sertifikat' => 'semua',
            ]))
            ->assertOk();
        $semuaTebus = collect($resSemua->viewData('rekapTebus')['rows'])->pluck('count', 'key');
        $this->assertSame($baseTebus['sudah_ditebus'] + 1, $semuaTebus['sudah_ditebus']);

        $afterSertif = collect($res->viewData('rekapStatusSertif')['rows'])->pluck('count', 'key');
        $afterPenjualan = collect($res->viewData('rekapPenjualan')['rows'])->pluck('count', 'key');
        $afterTebus = collect($res->viewData('rekapTebus')['rows'])->pluck('count', 'key');

        $this->assertSame($baseSertif['ready'] + 1, $afterSertif['ready']);
        $this->assertSame($baseSertif['agunan'] + 1, $afterSertif['agunan']);
        $this->assertSame($basePenjualan['terjual_kpr'] + 1, $afterPenjualan['terjual_kpr']);
        $this->assertSame($basePenjualan['belum_terjual'] + 1, $afterPenjualan['belum_terjual']);
        $this->assertSame($basePenjualan['terjual_cash_bertahap'] + 1, $afterPenjualan['terjual_cash_bertahap']);
        $this->assertSame($baseTebus['proses_tebus'] + 1, $afterTebus['proses_tebus']);
        $this->assertSame($baseTebus['sudah_ditebus'], $afterTebus['sudah_ditebus']);
    }

    public function test_hak_akses_permission_membatasi_route_dan_tampilan_kpr_vs_manager(): void
    {
        $lainnya = LegalSertifikat::create([
            'ubs_id' => $this->ubsAdl->id,
            'jenis_sertifikat' => LegalSertifikat::JENIS_LAINNYA,
            'nama_sertifikat' => 'PERM-FASUM-01',
            'status_sertif' => LegalSertifikat::STATUS_READY,
            'status_pengambilan' => LegalSertifikat::PENGAMBILAN_BELUM_DIAMBIL,
        ]);

        // 1. User tanpa permission sama sekali ditolak 403
        $plainUser = User::create([
            'nama_lengkap' => 'Test User Polos',
            'username' => 'test_plain_' . uniqid(),
            'no_hp' => '081200009999',
            'password' => Hash::make('password'),
            'is_global' => 0,
        ]);
        $this->actingAs($plainUser)->get(route('legal.sertifikat.index'))->assertForbidden();
        $this->actingAs($plainUser)->get(route('legal.sertifikat.dashboard'))->assertForbidden();
        $this->actingAs($plainUser)->get(route('legal.order.index'))->assertForbidden();

        // 2. KPR ditolak pada route tulis/import/arsip/history-delete Legal
        $this->actingAs($this->kprUser)->post(route('legal.sertifikat.store'), [])->assertForbidden();
        $this->actingAs($this->kprUser)->get(route('legal.sertifikat.import'))->assertForbidden();
        $this->actingAs($this->kprUser)->get(route('legal.sertifikat.diarsipkan'))->assertForbidden();
        $this->actingAs($this->kprUser)->get(route('legal.sertifikat.arsip'))->assertForbidden();
        $this->actingAs($this->kprUser)->delete(route('legal.sertifikat.destroy', $lainnya->id))->assertForbidden();

        // Export KPR tetap tidak mengikutsertakan baris Lain-lain meski query jenis_sertifikat kosong
        $kprExportRes = $this->actingAs($this->kprUser)->get(route('legal.sertifikat.export', [
            'ubs_id' => $this->ubsAdl->id,
            'jenis_sertifikat' => '',
        ]));
        $kprExportRes->assertOk();
        $sheet = IOFactory::load($kprExportRes->getFile()->getPathname())->getActiveSheet();
        $exportedNames = [];
        for ($r = 7; $r <= $sheet->getHighestRow(); $r++) {
            $exportedNames[] = $sheet->getCell("C{$r}")->getValue();
        }
        $this->assertNotContains('PERM-FASUM-01', $exportedNames);

        // 3. Manager (punya read + view-all + history + dashboard + export, tanpa edit/create/delete)
        $managerUser = User::create([
            'nama_lengkap' => 'Test Manager Monitoring',
            'username' => 'test_mgr_' . uniqid(),
            'no_hp' => '081200008888',
            'password' => Hash::make('password'),
            'is_global' => 1,
        ]);
        $managerUser->givePermissionTo([
            'legal.sertifikat.read',
            'legal.sertifikat.view-all',
            'legal.sertifikat.dashboard',
            'legal.sertifikat.history',
            'legal.sertifikat.export',
            'legal.order-sertifikat.read',
        ]);

        $mgrRes = $this->actingAs($managerUser)->get(route('legal.sertifikat.index', [
            'ubs_id' => $this->ubsAdl->id,
            'search' => 'PERM-FASUM-01',
        ]));
        $mgrRes->assertOk()
            ->assertSee('PERM-FASUM-01')
            ->assertDontSee('Unavailable')
            ->assertDontSee('Tambah Sertifikat')
            ->assertDontSee('Import Excel');
    }
}
