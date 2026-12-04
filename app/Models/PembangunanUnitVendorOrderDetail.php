<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PembangunanUnitVendorOrderDetail extends Model
{
    protected $table = 'pembangunan_unit_vendor_order_details';

    protected $fillable = [
        'vendor_order_id',
        'pekerjaan',
        'nama_vendor',
        'nominal',
        'keterangan',
    ];

    protected $casts = [
        'nominal' => 'decimal:2',
    ];

    public function vendorOrder(): BelongsTo
    {
        return $this->belongsTo(PembangunanUnitVendorOrder::class, 'vendor_order_id');
    }
}
