<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UpahBoronganDetail extends Model
{
    protected $table = 'upah_borongan_detail';

    protected $fillable = [
        'pengajuan_upah_id',
        'tukang_id',
        'pembangunan_unit_id',
        'pembangunan_unit_qc_id',
        'qc_urutan_ke',
        'pekerjaan',
        'blok',
        'keterangan',
        'tipe_progres',
        'progres',
        'nominal',
        'jumlah',
        'lembur_blok',
        'lembur_nominal',
        'kasbon',
        'sisa_upah',
        'ttd_transfer',
    ];

    protected $casts = [
        'qc_urutan_ke'   => 'integer',
        'progres'        => 'decimal:2',
        'nominal'        => 'decimal:2',
        'jumlah'         => 'decimal:2',
        'lembur_nominal' => 'decimal:2',
        'kasbon'         => 'decimal:2',
        'sisa_upah'      => 'decimal:2',
    ];

    public function pengajuan()
    {
        return $this->belongsTo(PengajuanUpahMingguan::class, 'pengajuan_upah_id');
    }

    public function tukang()
    {
        return $this->belongsTo(MasterTukang::class, 'tukang_id');
    }

    public function pembangunanUnit()
    {
        return $this->belongsTo(PembangunanUnit::class, 'pembangunan_unit_id');
    }

    public function pembangunanUnitQc()
    {
        return $this->belongsTo(PembangunanUnitQc::class, 'pembangunan_unit_qc_id');
    }
}
