<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PengajuanUpahMingguan extends Model
{
    protected $table = 'pengajuan_upah_mingguan';

    protected $fillable = [
        'nomor_pengajuan',
        'tanggal_pengajuan',
        'periode_mulai',
        'periode_selesai',
        'status',
        'total_harian_abm',
        'total_harian_mangoon',
        'total_borongan',
        'grand_total',
        'catatan',
        'alasan_penolakan',
        'created_by',
        'approved_manager_by',
        'approved_manager_at',
        'approved_akuntan_by',
        'approved_akuntan_at',
        'rejected_by',
        'rejected_at',
    ];

    protected $casts = [
        'tanggal_pengajuan'    => 'date',
        'periode_mulai'        => 'date',
        'periode_selesai'      => 'date',
        'total_harian_abm'     => 'decimal:2',
        'total_harian_mangoon' => 'decimal:2',
        'total_borongan'       => 'decimal:2',
        'grand_total'          => 'decimal:2',
        'approved_manager_at'  => 'datetime',
        'approved_akuntan_at'  => 'datetime',
        'rejected_at'          => 'datetime',
    ];

    public function upahHarian()
    {
        return $this->hasMany(UpahHarianTukang::class, 'pengajuan_upah_mingguan_id');
    }

    public function upahHarianAbm()
    {
        return $this->hasOne(UpahHarianTukang::class, 'pengajuan_upah_mingguan_id')
            ->where('jenis_referensi', 'perumahan');
    }

    public function upahHarianMangoon()
    {
        return $this->hasOne(UpahHarianTukang::class, 'pengajuan_upah_mingguan_id')
            ->where('jenis_referensi', 'mangoon');
    }

    public function boronganDetails()
    {
        return $this->hasMany(UpahBoronganDetail::class, 'pengajuan_upah_id');
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approvedManagerBy()
    {
        return $this->belongsTo(User::class, 'approved_manager_by');
    }

    public function approvedAkuntanBy()
    {
        return $this->belongsTo(User::class, 'approved_akuntan_by');
    }

    public function rejectedBy()
    {
        return $this->belongsTo(User::class, 'rejected_by');
    }
}
