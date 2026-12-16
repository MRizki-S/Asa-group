<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class LegalSertifikatHistory extends Model
{
    protected $table = 'legal_sertifikat_histories';

    public $timestamps = false;

    public const AKSI_CREATE = 'create';
    public const AKSI_IMPORT = 'import';
    public const AKSI_UPDATE = 'update';
    public const AKSI_ORDER_UPDATE = 'order_update';
    public const AKSI_ARCHIVE = 'archive';
    public const AKSI_UNARCHIVE = 'unarchive';
    public const AKSI_DELETE = 'delete';

    public const AKSI_LABELS = [
        self::AKSI_CREATE => 'Tambah Data',
        self::AKSI_IMPORT => 'Import Excel',
        self::AKSI_UPDATE => 'Update Data',
        self::AKSI_ORDER_UPDATE => 'Update via Order KPR',
        self::AKSI_ARCHIVE => 'Diarsipkan',
        self::AKSI_UNARCHIVE => 'Dikeluarkan dari Arsip',
        self::AKSI_DELETE => 'Hapus Master',
    ];

    protected $fillable = [
        'sertifikat_id',
        'order_id',
        'jenis_aksi',
        'status_sertif_lama',
        'status_sertif_baru',
        'status_tebus_lama',
        'status_tebus_baru',
        'status_pengambilan_lama',
        'status_pengambilan_baru',
        'jenis_sertifikat',
        'nama_sertifikat',
        'nomor_hgb_nibel',
        'luas_bidang',
        'status_penjualan',
        'keterangan',
        'changed_fields',
        'changed_by',
        'created_at',
    ];

    protected $casts = [
        'changed_fields' => 'array',
        'created_at' => 'datetime',
    ];

    /**
     * Riwayat bersifat permanen (append-only): tidak boleh diubah maupun dihapus.
     */
    protected static function booted(): void
    {
        static::updating(function () {
            throw new LogicException('Riwayat perubahan sertifikat bersifat permanen dan tidak boleh diubah.');
        });

        static::deleting(function () {
            throw new LogicException('Riwayat perubahan sertifikat bersifat permanen dan tidak boleh dihapus.');
        });
    }

    public function sertifikat(): BelongsTo
    {
        return $this->belongsTo(LegalSertifikat::class, 'sertifikat_id')->withTrashed();
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(LegalOrderSertifikat::class, 'order_id');
    }

    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }

    public function getJenisAksiLabelAttribute(): string
    {
        return self::AKSI_LABELS[$this->jenis_aksi] ?? $this->jenis_aksi;
    }

    public function getStatusSertifLamaLabelAttribute(): ?string
    {
        return $this->status_sertif_lama
            ? (LegalSertifikat::STATUS_SERTIF_LABELS[$this->status_sertif_lama] ?? $this->status_sertif_lama)
            : null;
    }

    public function getStatusSertifBaruLabelAttribute(): ?string
    {
        return $this->status_sertif_baru
            ? (LegalSertifikat::STATUS_SERTIF_LABELS[$this->status_sertif_baru] ?? $this->status_sertif_baru)
            : null;
    }

    public function getStatusTebusLamaLabelAttribute(): ?string
    {
        return $this->status_tebus_lama
            ? (LegalSertifikat::TEBUS_LABELS[$this->status_tebus_lama] ?? $this->status_tebus_lama)
            : null;
    }

    public function getStatusTebusBaruLabelAttribute(): ?string
    {
        return $this->status_tebus_baru
            ? (LegalSertifikat::TEBUS_LABELS[$this->status_tebus_baru] ?? $this->status_tebus_baru)
            : null;
    }

    public function getStatusPengambilanLamaLabelAttribute(): ?string
    {
        return $this->status_pengambilan_lama
            ? (LegalSertifikat::PENGAMBILAN_LABELS[$this->status_pengambilan_lama] ?? $this->status_pengambilan_lama)
            : null;
    }

    public function getStatusPengambilanBaruLabelAttribute(): ?string
    {
        return $this->status_pengambilan_baru
            ? (LegalSertifikat::PENGAMBILAN_LABELS[$this->status_pengambilan_baru] ?? $this->status_pengambilan_baru)
            : null;
    }

    public function getStatusPenjualanLabelAttribute(): ?string
    {
        return $this->status_penjualan
            ? (LegalSertifikat::PENJUALAN_LABELS[$this->status_penjualan] ?? $this->status_penjualan)
            : null;
    }

    public function hasStatusTransition(): bool
    {
        return $this->status_sertif_lama !== $this->status_sertif_baru
            || $this->status_tebus_lama !== $this->status_tebus_baru
            || $this->status_pengambilan_lama !== $this->status_pengambilan_baru;
    }
}
