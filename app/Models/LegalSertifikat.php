<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class LegalSertifikat extends Model
{
    use SoftDeletes;

    protected $table = 'legal_sertifikat';

    public const JENIS_BLOK = 'blok';
    public const JENIS_LAINNYA = 'lainnya';

    public const STATUS_AGUNAN = 'agunan';
    public const STATUS_READY = 'ready';
    public const STATUS_PROSES_BPN = 'proses_bpn';
    public const STATUS_BELUM_PROSES_BPN = 'belum_proses_bpn';

    public const PENJUALAN_BELUM_TERJUAL = 'belum_terjual';
    public const PENJUALAN_TIDAK_DIJUAL = 'tidak_dijual';
    public const PENJUALAN_CASH_BERTAHAP = 'terjual_cash_bertahap';
    public const PENJUALAN_CASH_KERAS = 'terjual_cash_keras';
    public const PENJUALAN_KPR = 'terjual_kpr';

    public const TEBUS_BELUM_DITEBUS = 'belum_ditebus';
    public const TEBUS_PROSES_TEBUS = 'proses_tebus';
    public const TEBUS_SUDAH_DITEBUS = 'sudah_ditebus';
    public const TEBUS_BPN = 'bpn';
    public const TEBUS_SUDAH_DITERIMA = 'sudah_diterima';

    public const PENGAMBILAN_BELUM_DIAMBIL = 'belum_diambil';
    public const PENGAMBILAN_SUDAH_DIAMBIL = 'sudah_diambil';
    public const PENGAMBILAN_SUDAH_DITERIMA = 'sudah_diterima';

    public const KODE_UBS_PERUMAHAAN = ['ADL', 'LHR'];

    public const JENIS_LABELS = [
        self::JENIS_BLOK => 'Blok',
        self::JENIS_LAINNYA => 'Lain-lain',
    ];

    public const STATUS_SERTIF_LABELS = [
        self::STATUS_AGUNAN => 'Agunan',
        self::STATUS_READY => 'Ready',
        self::STATUS_PROSES_BPN => 'Proses BPN',
        self::STATUS_BELUM_PROSES_BPN => 'Belum Proses BPN',
    ];

    public const PENJUALAN_LABELS = [
        self::PENJUALAN_BELUM_TERJUAL => 'Belum Terjual',
        self::PENJUALAN_TIDAK_DIJUAL => 'Tidak Dijual',
        self::PENJUALAN_CASH_BERTAHAP => 'Terjual (Cash Bertahap)',
        self::PENJUALAN_CASH_KERAS => 'Terjual (Cash Keras)',
        self::PENJUALAN_KPR => 'Terjual (KPR)',
    ];

    public const TEBUS_LABELS = [
        self::TEBUS_BELUM_DITEBUS => 'Belum Ditebus',
        self::TEBUS_PROSES_TEBUS => 'Proses Tebus',
        self::TEBUS_SUDAH_DITEBUS => 'Sudah Ditebus',
        self::TEBUS_BPN => 'BPN',
        self::TEBUS_SUDAH_DITERIMA => 'Sudah Diterima',
    ];

    public const PENGAMBILAN_LABELS = [
        self::PENGAMBILAN_BELUM_DIAMBIL => 'Belum Diambil',
        self::PENGAMBILAN_SUDAH_DIAMBIL => 'Sudah Diambil',
        self::PENGAMBILAN_SUDAH_DITERIMA => 'Sudah Diterima',
    ];

    public const TRACKED_FIELDS = [
        'ubs_id',
        'jenis_sertifikat',
        'nama_sertifikat',
        'nomor_hgb_nibel',
        'status_sertif',
        'luas_bidang',
        'status_penjualan',
        'keterangan',
        'status_tebus',
        'status_pengambilan',
    ];

    protected $fillable = [
        'ubs_id',
        'jenis_sertifikat',
        'nama_sertifikat',
        'nomor_hgb_nibel',
        'status_sertif',
        'luas_bidang',
        'status_penjualan',
        'keterangan',
        'status_tebus',
        'status_pengambilan',
        'created_by',
        'updated_by',
        'archived_at',
        'archived_by',
    ];

    protected $casts = [
        'archived_at' => 'datetime',
    ];

    public function ubs(): BelongsTo
    {
        return $this->belongsTo(Ubs::class, 'ubs_id');
    }

    public function histories(): HasMany
    {
        return $this->hasMany(LegalSertifikatHistory::class, 'sertifikat_id')
            ->orderByDesc('created_at')
            ->orderByDesc('id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(LegalOrderSertifikat::class, 'sertifikat_id')
            ->orderByDesc('created_at')
            ->orderByDesc('id');
    }

    public function activeOrder(): HasOne
    {
        return $this->hasOne(LegalOrderSertifikat::class, 'sertifikat_id')
            ->whereIn('status', LegalOrderSertifikat::ACTIVE_STATUSES)
            ->latestOfMany();
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function archivedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'archived_by');
    }

    public function scopeActiveNotArchived(Builder $query): Builder
    {
        return $query->whereNull('archived_at');
    }

    public function scopeOnlyArchived(Builder $query): Builder
    {
        return $query->whereNotNull('archived_at');
    }

    public function isArchived(): bool
    {
        return $this->archived_at !== null;
    }

    public function isBlok(): bool
    {
        return $this->jenis_sertifikat === self::JENIS_BLOK;
    }

    public function isLainnya(): bool
    {
        return $this->jenis_sertifikat === self::JENIS_LAINNYA;
    }

    public function getJenisLabelAttribute(): string
    {
        return self::JENIS_LABELS[$this->jenis_sertifikat] ?? $this->jenis_sertifikat;
    }

    public function getStatusSertifLabelAttribute(): string
    {
        return self::STATUS_SERTIF_LABELS[$this->status_sertif] ?? $this->status_sertif;
    }

    public function getStatusPenjualanLabelAttribute(): ?string
    {
        return $this->status_penjualan ? (self::PENJUALAN_LABELS[$this->status_penjualan] ?? $this->status_penjualan) : null;
    }

    public function getStatusTebusLabelAttribute(): ?string
    {
        return $this->status_tebus ? (self::TEBUS_LABELS[$this->status_tebus] ?? $this->status_tebus) : null;
    }

    public function getStatusPengambilanLabelAttribute(): ?string
    {
        return $this->status_pengambilan ? (self::PENGAMBILAN_LABELS[$this->status_pengambilan] ?? $this->status_pengambilan) : null;
    }

    /**
     * Label gabungan untuk kolom Status Tebus / Ambil di tabel utama.
     */
    public function getStatusTebusAmbilLabelAttribute(): ?string
    {
        if ($this->status_sertif === self::STATUS_READY) {
            return $this->status_pengambilan_label;
        }

        return $this->status_tebus_label ?? $this->status_pengambilan_label;
    }

    /**
     * Daftar UBS perumahan yang dikelola di modul Legal (ADL & LHR).
     */
    public static function perumahanUbs(): Collection
    {
        return Ubs::whereIn('kode_ubs', self::KODE_UBS_PERUMAHAAN)
            ->orderBy('id')
            ->get();
    }

    /**
     * Memilih satu ID perumahan aktif (default Asa Dreamland / ADL, atau perumahan user pada mode KPR).
     */
    public static function resolveSelectedUbsId(?string $requestedUbsId, Collection $perumahanList, bool $isKprMode = false): string
    {
        $allowedUbsIds = $perumahanList->pluck('id')->map(fn ($id) => (string) $id)->all();

        if ($requestedUbsId !== null && $requestedUbsId !== '' && in_array($requestedUbsId, $allowedUbsIds, true)) {
            return $requestedUbsId;
        }

        if ($isKprMode) {
            $userPerumahaanName = Auth::user()?->perumahaan?->nama_perumahaan;
            if ($userPerumahaanName) {
                $matched = $perumahanList->first(
                    fn ($ubs) => strcasecmp($ubs->nama_ubs, $userPerumahaanName) === 0
                );
                if ($matched) {
                    return (string) $matched->id;
                }
            }
        }

        $defaultAdl = $perumahanList->firstWhere('kode_ubs', 'ADL') ?? $perumahanList->first();

        return (string) ($defaultAdl?->id ?? '');
    }

    /**
     * @param  array<int, int>  $allowedUbsIds
     * @return array<string, mixed>
     */
    public static function validationRules(array $allowedUbsIds): array
    {
        return [
            'ubs_id' => ['required', 'integer', Rule::in($allowedUbsIds)],
            'jenis_sertifikat' => ['required', Rule::in(array_keys(self::JENIS_LABELS))],
            'nama_sertifikat' => ['required', 'string', 'max:255'],
            'nomor_hgb_nibel' => ['nullable', 'string', 'max:255'],
            'status_sertif' => ['required', Rule::in(array_keys(self::STATUS_SERTIF_LABELS))],
            'luas_bidang' => ['nullable', 'string', 'max:100'],
            'status_penjualan' => ['nullable', Rule::in(array_keys(self::PENJUALAN_LABELS))],
            'keterangan' => ['nullable', 'string', 'max:2000'],
            'status_tebus' => ['nullable', Rule::in(array_keys(self::TEBUS_LABELS))],
            'status_pengambilan' => ['nullable', Rule::in(array_keys(self::PENGAMBILAN_LABELS))],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function validationMessages(): array
    {
        return [
            'ubs_id.required' => 'Perumahan wajib dipilih.',
            'ubs_id.in' => 'Perumahan tidak valid.',
            'jenis_sertifikat.required' => 'Jenis sertifikat wajib dipilih.',
            'nama_sertifikat.required' => 'Nama blok / sertifikat wajib diisi.',
            'status_sertif.required' => 'Status sertifikat wajib dipilih.',
        ];
    }

    /**
     * Memperbarui sertifikat dari data tervalidasi dan mencatat riwayat jika ada perubahan.
     *
     * @param  array<string, mixed>  $validated
     */
    public function applyValidatedUpdate(array $validated, ?int $orderId = null, ?int $userId = null): bool
    {
        $normalizedStatus = self::normalizeStatusTebusAmbil(
            $validated['status_sertif'],
            $validated['status_tebus'] ?? null,
            $validated['status_pengambilan'] ?? null
        );

        $nullableTrim = static function (?string $value): ?string {
            if ($value === null) {
                return null;
            }
            $trimmed = trim($value);

            return $trimmed === '' ? null : $trimmed;
        };

        $before = $this->only(self::TRACKED_FIELDS);

        $newData = [
            'ubs_id' => (int) $validated['ubs_id'],
            'jenis_sertifikat' => $validated['jenis_sertifikat'],
            'nama_sertifikat' => trim((string) $validated['nama_sertifikat']),
            'nomor_hgb_nibel' => $nullableTrim($validated['nomor_hgb_nibel'] ?? null),
            'status_sertif' => $validated['status_sertif'],
            'luas_bidang' => $nullableTrim($validated['luas_bidang'] ?? null),
            'status_penjualan' => ($validated['status_penjualan'] ?? null) ?: null,
            'keterangan' => $nullableTrim($validated['keterangan'] ?? null),
            'status_tebus' => $normalizedStatus['status_tebus'],
            'status_pengambilan' => $normalizedStatus['status_pengambilan'],
        ];

        $hasChanges = false;
        foreach (self::TRACKED_FIELDS as $field) {
            if ((string) ($before[$field] ?? '') !== (string) ($newData[$field] ?? '')) {
                $hasChanges = true;
                break;
            }
        }

        $actorId = $userId ?? Auth::id();
        $aksi = $orderId !== null
            ? LegalSertifikatHistory::AKSI_ORDER_UPDATE
            : LegalSertifikatHistory::AKSI_UPDATE;

        DB::transaction(function () use ($newData, $before, $hasChanges, $actorId, $aksi, $orderId) {
            $this->update(array_merge($newData, [
                'updated_by' => $actorId,
            ]));

            if ($hasChanges) {
                $this->recordHistory($aksi, $before, $orderId, $actorId);
            }
        });

        return $hasChanges;
    }

    /**
     * Menyelaraskan nilai status_tebus dan status_pengambilan sesuai status_sertif.
     *
     * @return array{status_tebus: ?string, status_pengambilan: ?string}
     */
    public static function normalizeStatusTebusAmbil(
        string $statusSertif,
        ?string $statusTebus = null,
        ?string $statusPengambilan = null
    ): array {
        return match ($statusSertif) {
            self::STATUS_READY => [
                'status_tebus' => null,
                'status_pengambilan' => $statusPengambilan ?: null,
            ],
            self::STATUS_AGUNAN, self::STATUS_PROSES_BPN => [
                'status_tebus' => $statusTebus ?: null,
                'status_pengambilan' => null,
            ],
            default => [
                'status_tebus' => null,
                'status_pengambilan' => null,
            ],
        };
    }

    /**
     * Mencatat riwayat perubahan permanen untuk sertifikat ini.
     *
     * @param  array<string, mixed>  $before
     */
    public function recordHistory(
        string $jenisAksi,
        array $before = [],
        ?int $orderId = null,
        ?int $userId = null
    ): LegalSertifikatHistory {
        $changedFields = [];

        if (! empty($before)) {
            foreach (self::TRACKED_FIELDS as $field) {
                $oldValue = $before[$field] ?? null;
                $newValue = $this->{$field};

                if ((string) ($oldValue ?? '') !== (string) ($newValue ?? '')) {
                    $changedFields[$field] = [
                        'old' => $oldValue,
                        'new' => $newValue,
                    ];
                }
            }
        }

        $isDelete = $jenisAksi === LegalSertifikatHistory::AKSI_DELETE;

        return LegalSertifikatHistory::create([
            'sertifikat_id' => $this->id,
            'order_id' => $orderId,
            'jenis_aksi' => $jenisAksi,
            'status_sertif_lama' => $before['status_sertif'] ?? ($isDelete ? $this->status_sertif : null),
            'status_sertif_baru' => $isDelete ? null : $this->status_sertif,
            'status_tebus_lama' => $before['status_tebus'] ?? ($isDelete ? $this->status_tebus : null),
            'status_tebus_baru' => $isDelete ? null : $this->status_tebus,
            'status_pengambilan_lama' => $before['status_pengambilan'] ?? ($isDelete ? $this->status_pengambilan : null),
            'status_pengambilan_baru' => $isDelete ? null : $this->status_pengambilan,
            'jenis_sertifikat' => $this->jenis_sertifikat,
            'nama_sertifikat' => $this->nama_sertifikat,
            'nomor_hgb_nibel' => $this->nomor_hgb_nibel,
            'luas_bidang' => $this->luas_bidang,
            'status_penjualan' => $this->status_penjualan,
            'keterangan' => $this->keterangan,
            'changed_fields' => empty($changedFields) ? null : $changedFields,
            'changed_by' => $userId ?? Auth::id(),
            'created_at' => now(),
        ]);
    }
}
