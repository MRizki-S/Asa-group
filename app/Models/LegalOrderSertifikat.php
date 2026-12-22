<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LegalOrderSertifikat extends Model
{
    protected $table = 'legal_order_sertifikat';

    public const STATUS_MENUNGGU_KONFIRMASI = 'menunggu_konfirmasi';
    public const STATUS_DIPROSES = 'diproses';
    public const STATUS_SELESAI = 'selesai';
    public const STATUS_DIBATALKAN = 'dibatalkan';

    public const ACTIVE_STATUSES = [
        self::STATUS_MENUNGGU_KONFIRMASI,
        self::STATUS_DIPROSES,
    ];

    public const STATUS_LABELS = [
        self::STATUS_MENUNGGU_KONFIRMASI => 'Menunggu Konfirmasi',
        self::STATUS_DIPROSES => 'Diproses',
        self::STATUS_SELESAI => 'Selesai',
        self::STATUS_DIBATALKAN => 'Dibatalkan',
    ];

    protected $fillable = [
        'nomor_order',
        'ubs_id',
        'sertifikat_id',
        'keperluan',
        'alasan_batal',
        'target_tanggal',
        'status',
        'diminta_oleh',
        'dikonfirmasi_oleh',
        'dikonfirmasi_at',
        'diselesaikan_oleh',
        'diselesaikan_at',
        'dibatalkan_oleh',
        'dibatalkan_at',
    ];

    protected $casts = [
        'target_tanggal' => 'date',
        'dikonfirmasi_at' => 'datetime',
        'diselesaikan_at' => 'datetime',
        'dibatalkan_at' => 'datetime',
    ];

    public function ubs(): BelongsTo
    {
        return $this->belongsTo(Ubs::class, 'ubs_id');
    }

    public function sertifikat(): BelongsTo
    {
        return $this->belongsTo(LegalSertifikat::class, 'sertifikat_id')->withTrashed();
    }

    public function dimintaOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diminta_oleh');
    }

    public function dikonfirmasiOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dikonfirmasi_oleh');
    }

    public function diselesaikanOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diselesaikan_oleh');
    }

    public function dibatalkanOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibatalkan_oleh');
    }

    public function histories(): HasMany
    {
        return $this->hasMany(LegalSertifikatHistory::class, 'order_id')
            ->orderByDesc('created_at');
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->whereIn('status', self::ACTIVE_STATUSES);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }

    public function isAktif(): bool
    {
        return in_array($this->status, self::ACTIVE_STATUSES, true);
    }

    public function isSelesai(): bool
    {
        return $this->status === self::STATUS_SELESAI;
    }

    public function isDibatalkan(): bool
    {
        return $this->status === self::STATUS_DIBATALKAN;
    }

    /**
     * Menghasilkan nomor order unik harian dengan format ORD-LGL-YYYYMMDD-XXX.
     */
    public static function generateNomorOrder(): string
    {
        $prefix = 'ORD-LGL-' . now()->format('Ymd') . '-';

        $lastOrder = self::where('nomor_order', 'like', $prefix . '%')
            ->orderByDesc('nomor_order')
            ->lockForUpdate()
            ->first();

        $nextNumber = 1;
        if ($lastOrder) {
            $lastSequence = (int) substr($lastOrder->nomor_order, strlen($prefix));
            $nextNumber = $lastSequence + 1;
        }

        return $prefix . str_pad((string) $nextNumber, 3, '0', STR_PAD_LEFT);
    }
}
