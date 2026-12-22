<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PembangunanUnitVendorOrder extends Model
{
    protected $table = 'pembangunan_unit_vendor_orders';

    protected $fillable = [
        'nomor_pengajuan',
        'pembangunan_unit_id',
        'pembangunan_unit_qc_id',
        'tanggal',
        'status',
        'catatan',
        'alasan_tolak',
        'created_by',
        'acc_by',
        'tanggal_acc',
    ];

    protected $casts = [
        'tanggal' => 'date',
        'tanggal_acc' => 'datetime',
    ];

    public function details(): HasMany
    {
        return $this->hasMany(PembangunanUnitVendorOrderDetail::class, 'vendor_order_id');
    }

    public function pembangunanUnit(): BelongsTo
    {
        return $this->belongsTo(PembangunanUnit::class, 'pembangunan_unit_id');
    }

    public function qc(): BelongsTo
    {
        return $this->belongsTo(PembangunanUnitQc::class, 'pembangunan_unit_qc_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function accBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'acc_by');
    }

    public function getTotalNominalAttribute(): float
    {
        return (float) $this->details->sum('nominal');
    }
}
