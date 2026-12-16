<?php

namespace Tests\Feature;

use App\Models\LegalOrderSertifikat;
use App\Models\LegalSertifikat;
use App\Models\LegalSertifikatHistory;
use App\Models\Ubs;
use App\Models\User;
use App\Services\NotificationPribadiService;
use Database\Seeders\Permissions\LegalPermissionSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Mockery;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class LegalOrderSertifikatTest extends TestCase
{
    use DatabaseTransactions;

    protected $connectionsToTransact = ['mysql'];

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

        $this->legalUser = User::create([
            'nama_lengkap' => 'Test Staf Legal Order',
            'username' => 'test_legal_ord_' . uniqid(),
            'no_hp' => '081200003333',
            'password' => Hash::make('password'),
            'is_global' => 1,
        ]);
        $this->legalUser->givePermissionTo([
            'legal.sertifikat.read',
            'legal.sertifikat.view-all',
            'legal.sertifikat.history',
            'legal.order-sertifikat.read',
            'legal.order-sertifikat.create',
            'legal.order-sertifikat.edit-order',
            'legal.order-sertifikat.cancel',
            'legal.order-sertifikat.konfirmasi-proses',
        ]);

        $this->kprUser = User::create([
            'nama_lengkap' => 'Budi KPR',
            'username' => 'test_kpr_ord_' . uniqid(),
            'no_hp' => '081200004444',
            'password' => Hash::make('password'),
            'is_global' => 0,
        ]);
        $this->kprUser->givePermissionTo([
            'legal.sertifikat.read',
            'legal.sertifikat.history',
            'legal.order-sertifikat.read',
            'legal.order-sertifikat.create',
            'legal.order-sertifikat.edit-order',
            'legal.order-sertifikat.cancel',
        ]);

        putenv('FONNTE_NO_STAF_LEGAL=6285238617670');
        $_ENV['FONNTE_NO_STAF_LEGAL'] = '6285238617670';
        $_SERVER['FONNTE_NO_STAF_LEGAL'] = '6285238617670';
    }

    public function test_ajukan_order_menahan_duplikat_blok_dan_kirim_wa_staf_legal(): void
    {
        $blok = LegalSertifikat::create([
            'ubs_id' => $this->ubsAdl->id,
            'jenis_sertifikat' => LegalSertifikat::JENIS_BLOK,
            'nama_sertifikat' => 'ORD-G01',
            'nomor_hgb_nibel' => 'SHGB No. 1887',
            'status_sertif' => LegalSertifikat::STATUS_AGUNAN,
            'status_tebus' => LegalSertifikat::TEBUS_BELUM_DITEBUS,
        ]);

        $lainnya = LegalSertifikat::create([
            'ubs_id' => $this->ubsAdl->id,
            'jenis_sertifikat' => LegalSertifikat::JENIS_LAINNYA,
            'nama_sertifikat' => 'Fasum Jalan',
            'status_sertif' => LegalSertifikat::STATUS_READY,
            'status_pengambilan' => LegalSertifikat::PENGAMBILAN_BELUM_DIAMBIL,
        ]);

        $mockWa = Mockery::mock(NotificationPribadiService::class);
        $mockWa->shouldReceive('sendWhatsApp')
            ->once()
            ->withArgs(function (string $noHp, string $message) {
                return $noHp === '6285238617670'
                    && str_contains($message, 'ORD-G01 (ADL)')
                    && str_contains($message, 'SHGB No. 1887')
                    && str_contains($message, 'Agunan (Belum Ditebus)')
                    && str_contains($message, 'Penebusan untuk akad KPR')
                    && str_contains($message, 'Budi KPR');
            })
            ->andReturn(true);
        $this->app->instance(NotificationPribadiService::class, $mockWa);

        // 1. Order sertifikat Blok dengan target_tanggal null berhasil
        $this->actingAs($this->kprUser)->post(route('legal.order.store'), [
            'sertifikat_id' => $blok->id,
            'keperluan' => 'Penebusan untuk akad KPR',
            'target_tanggal' => '',
        ])->assertRedirect()->assertSessionHas('success');

        $order = LegalOrderSertifikat::where('sertifikat_id', $blok->id)->firstOrFail();
        $this->assertSame(LegalOrderSertifikat::STATUS_MENUNGGU_KONFIRMASI, $order->status);
        $this->assertNull($order->target_tanggal);

        // 2. Order ulang blok yang sama saat masih aktif ditolak
        $this->actingAs($this->kprUser)->post(route('legal.order.store'), [
            'sertifikat_id' => $blok->id,
            'keperluan' => 'Order dobel',
        ])->assertRedirect()->assertSessionHas('error');

        // 3. Order sertifikat jenis Lain-lain ditolak
        $this->actingAs($this->kprUser)->post(route('legal.order.store'), [
            'sertifikat_id' => $lainnya->id,
            'keperluan' => 'Coba order fasum',
        ])->assertRedirect()->assertSessionHas('error');

        // 4. Halaman Sirkulasi menampilkan badge Order Aktif dan tombol Order disabled
        $indexRes = $this->actingAs($this->kprUser)->get(route('legal.sertifikat.index', [
            'ubs_id' => $this->ubsAdl->id,
            'search' => 'ORD-G01',
        ]));
        $indexRes->assertOk();
        $indexRes->assertSee('Order Aktif');
        $indexRes->assertSee('disabled');
    }

    public function test_edit_dan_batalkan_order_kirim_wa_detail_serta_bebaskan_blok(): void
    {
        $blok = LegalSertifikat::create([
            'ubs_id' => $this->ubsAdl->id,
            'jenis_sertifikat' => LegalSertifikat::JENIS_BLOK,
            'nama_sertifikat' => 'ORD-G02',
            'nomor_hgb_nibel' => null,
            'status_sertif' => LegalSertifikat::STATUS_PROSES_BPN,
        ]);

        $order = LegalOrderSertifikat::create([
            'nomor_order' => 'ORD-LGL-TEST-001',
            'ubs_id' => $this->ubsAdl->id,
            'sertifikat_id' => $blok->id,
            'keperluan' => 'Keperluan awal',
            'target_tanggal' => '2026-12-20',
            'status' => LegalOrderSertifikat::STATUS_MENUNGGU_KONFIRMASI,
            'diminta_oleh' => $this->kprUser->id,
        ]);

        $mockWa = Mockery::mock(NotificationPribadiService::class);
        $mockWa->shouldReceive('sendWhatsApp')
            ->once()
            ->withArgs(function (string $noHp, string $message) {
                return $noHp === '6285238617670'
                    && str_contains($message, 'PERUBAHAN DETAIL ORDER SERTIFIKAT')
                    && str_contains($message, 'ORD-G02 (ADL)')
                    && str_contains($message, 'Keperluan awal → *Keperluan revisi*')
                    && str_contains($message, '20 Des 2026 → *25 Des 2026*');
            })
            ->andReturn(true);

        $mockWa->shouldReceive('sendWhatsApp')
            ->once()
            ->withArgs(function (string $noHp, string $message) {
                return $noHp === '6285238617670'
                    && str_contains($message, 'PEMBATALAN ORDER SERTIFIKAT')
                    && str_contains($message, 'ORD-G02 (ADL)')
                    && str_contains($message, 'Jadwal akad mundur');
            })
            ->andReturn(true);

        $this->app->instance(NotificationPribadiService::class, $mockWa);

        // 1. Edit order
        $this->actingAs($this->kprUser)->put(route('legal.order.update', $order->id), [
            'keperluan' => 'Keperluan revisi',
            'target_tanggal' => '2026-12-25',
        ])->assertRedirect()->assertSessionHas('success');

        $order->refresh();
        $this->assertSame('Keperluan revisi', $order->keperluan);
        $this->assertSame('2026-12-25', $order->target_tanggal?->format('Y-m-d'));

        // 2. Batalkan order dengan alasan opsional
        $this->actingAs($this->kprUser)->patch(route('legal.order.cancel', $order->id), [
            'alasan_batal' => 'Jadwal akad mundur',
        ])->assertRedirect()->assertSessionHas('success');

        $order->refresh();
        $this->assertSame(LegalOrderSertifikat::STATUS_DIBATALKAN, $order->status);
        $this->assertSame('Jadwal akad mundur', $order->alasan_batal);

        // 3. Default halaman Order hanya tampilkan status aktif, tidak menampilkan yang dibatalkan
        $this->actingAs($this->legalUser)
            ->get(route('legal.order.index', ['ubs_id' => $this->ubsAdl->id]))
            ->assertOk()
            ->assertViewHas('orders', fn ($list) => ! $list->contains('id', $order->id));

        // 4. Filter Semua maupun status dibatalkan tidak menyertakan order yang sudah dibatalkan
        $semuaRes = $this->actingAs($this->legalUser)
            ->get(route('legal.order.index', ['ubs_id' => $this->ubsAdl->id, 'status' => 'semua']))
            ->assertOk()
            ->assertViewHas('orders', fn ($list) => ! $list->contains('id', $order->id));

        $summary = $semuaRes->viewData('summary');
        $this->assertSame($summary['aktif'] + $summary['selesai'], $summary['semua']);

        $this->actingAs($this->legalUser)
            ->get(route('legal.order.index', ['ubs_id' => $this->ubsAdl->id, 'status' => 'dibatalkan']))
            ->assertOk()
            ->assertViewHas('orders', fn ($list) => ! $list->contains('id', $order->id));

        // 5. Setelah dibatalkan, blok bisa di-order ulang
        $this->assertFalse(
            LegalOrderSertifikat::where('sertifikat_id', $blok->id)->aktif()->exists()
        );
    }

    public function test_staf_legal_proses_dan_edit_sertifikat_langsung_dari_order_tanpa_notif_balik(): void
    {
        $blok = LegalSertifikat::create([
            'ubs_id' => $this->ubsAdl->id,
            'jenis_sertifikat' => LegalSertifikat::JENIS_BLOK,
            'nama_sertifikat' => 'ORD-G03',
            'nomor_hgb_nibel' => 'SHGB No. 3333',
            'status_sertif' => LegalSertifikat::STATUS_AGUNAN,
            'luas_bidang' => '72 m2',
            'status_penjualan' => LegalSertifikat::PENJUALAN_KPR,
            'status_tebus' => LegalSertifikat::TEBUS_BELUM_DITEBUS,
        ]);

        $order = LegalOrderSertifikat::create([
            'nomor_order' => 'ORD-LGL-TEST-002',
            'ubs_id' => $this->ubsAdl->id,
            'sertifikat_id' => $blok->id,
            'keperluan' => 'Proses tebus untuk akad',
            'target_tanggal' => '2026-12-30',
            'status' => LegalOrderSertifikat::STATUS_MENUNGGU_KONFIRMASI,
            'diminta_oleh' => $this->kprUser->id,
        ]);

        // Pastikan TIDAK ada WA terkirim saat selesai
        $mockWa = Mockery::mock(NotificationPribadiService::class);
        $mockWa->shouldNotReceive('sendWhatsApp');
        $this->app->instance(NotificationPribadiService::class, $mockWa);

        // 0. User KPR ditolak 403 saat mencoba proses atau update sertifikat dari order
        $this->actingAs($this->kprUser)
            ->patch(route('legal.order.process', $order->id))
            ->assertForbidden();
        $this->actingAs($this->kprUser)
            ->put(route('legal.order.updateSertifikat', $order->id), [])
            ->assertForbidden();
        $this->actingAs($this->kprUser)
            ->get(route('legal.order.editSertifikat', $order->id))
            ->assertOk()
            ->assertSee('Proses tebus untuk akad')
            ->assertDontSee('Simpan Perubahan Sertifikat');

        // 1. Legal klik Proses -> status menjadi diproses
        $this->actingAs($this->legalUser)
            ->patch(route('legal.order.process', $order->id))
            ->assertRedirect();

        $order->refresh();
        $this->assertSame(LegalOrderSertifikat::STATUS_DIPROSES, $order->status);

        // 1b. Halaman redirect Detail Order & Edit Sertifikat tampil lengkap beserta keperluan
        $this->actingAs($this->legalUser)
            ->get(route('legal.order.editSertifikat', $order->id))
            ->assertOk()
            ->assertSee('ORD-LGL-TEST-002')
            ->assertSee('Proses tebus untuk akad')
            ->assertSee('Simpan Perubahan Sertifikat');

        // 2. Legal update sertifikat tahap 1 (tanpa centang tandai_selesai) -> status order tetap diproses
        $this->actingAs($this->legalUser)->put(route('legal.order.updateSertifikat', $order->id), [
            'ubs_id' => $this->ubsAdl->id,
            'jenis_sertifikat' => LegalSertifikat::JENIS_BLOK,
            'nama_sertifikat' => 'ORD-G03',
            'nomor_hgb_nibel' => 'SHGB No. 3333',
            'status_sertif' => LegalSertifikat::STATUS_AGUNAN,
            'luas_bidang' => '72 m2',
            'status_penjualan' => LegalSertifikat::PENJUALAN_KPR,
            'keterangan' => 'Proses pengajuan tebus ke bank',
            'status_tebus' => LegalSertifikat::TEBUS_PROSES_TEBUS,
            'tandai_selesai' => 0,
        ])->assertRedirect(route('legal.order.index', ['ubs_id' => $this->ubsAdl->id]));

        $order->refresh();
        $blok->refresh();
        $this->assertSame(LegalOrderSertifikat::STATUS_DIPROSES, $order->status);
        $this->assertSame(LegalSertifikat::TEBUS_PROSES_TEBUS, $blok->status_tebus);

        // 3. Legal update sertifikat tahap 2 (Ready + centang tandai_selesai) -> order selesai & history tercatat
        $this->actingAs($this->legalUser)->put(route('legal.order.updateSertifikat', $order->id), [
            'ubs_id' => $this->ubsAdl->id,
            'jenis_sertifikat' => LegalSertifikat::JENIS_BLOK,
            'nama_sertifikat' => 'ORD-G03',
            'nomor_hgb_nibel' => 'SHGB No. 3333',
            'status_sertif' => LegalSertifikat::STATUS_READY,
            'luas_bidang' => '72 m2',
            'status_penjualan' => LegalSertifikat::PENJUALAN_KPR,
            'keterangan' => 'Sudah di brangkas resmi',
            'status_pengambilan' => LegalSertifikat::PENGAMBILAN_BELUM_DIAMBIL,
            'tandai_selesai' => 1,
        ])->assertRedirect();

        $order->refresh();
        $blok->refresh();
        $this->assertSame(LegalOrderSertifikat::STATUS_SELESAI, $order->status);
        $this->assertSame(LegalSertifikat::STATUS_READY, $blok->status_sertif);
        $this->assertNull($blok->status_tebus);

        $this->assertDatabaseHas('legal_sertifikat_histories', [
            'sertifikat_id' => $blok->id,
            'order_id' => $order->id,
            'jenis_aksi' => LegalSertifikatHistory::AKSI_ORDER_UPDATE,
            'status_sertif_baru' => LegalSertifikat::STATUS_READY,
        ]);

        // 4. Default halaman Order tidak menampilkan yang Selesai, baru tampil saat difilter Selesai
        $this->actingAs($this->legalUser)
            ->get(route('legal.order.index', ['ubs_id' => $this->ubsAdl->id]))
            ->assertOk()
            ->assertViewHas('orders', fn ($list) => ! $list->contains('id', $order->id));

        $this->actingAs($this->legalUser)
            ->get(route('legal.order.index', ['ubs_id' => $this->ubsAdl->id, 'status' => 'selesai']))
            ->assertOk()
            ->assertSee('ORD-LGL-TEST-002');
    }
}
