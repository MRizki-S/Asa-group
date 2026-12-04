<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PembangunanUnitQc extends Model
{
    protected $table = 'pembangunan_unit_qc';
    protected $fillable = [
        'pembangunan_unit_id',
        'master_qc_urutan_id',
        'qc_urutan_ke',
        'nama_qc',
        'bobot',
        'is_servis',
        'tanggal_mulai',
        'tanggal_selesai'
    ];

    public function orders()
    {
        return $this->hasMany(PembangunanUnitBarangOrder::class, 'pembangunan_unit_qc_id');
    }

    public function pembangunanUnit()
    {
        return $this->belongsTo(PembangunanUnit::class, 'pembangunan_unit_id');
    }

    public function masterQc()
    {
        return $this->belongsTo(MasterQcUrutan::class, 'master_qc_urutan_id');
    }

    public function pembangunanUnitQcTask()
    {
        return $this->hasMany(PembangunanUnitQcTask::class);
    }

    public function pembangunanUnitRapBahan()
    {
        return $this->hasMany(PembangunanUnitRapBahan::class);
    }
    public function pembangunanUnitRapUpah()
    {
        return $this->hasMany(PembangunanUnitRapUpah::class);
    }

    public function pembangunanUnitUpahPengajuan()
    {
        return $this->hasMany(PembangunanUnitUpahPengajuan::class, 'pembangunan_unit_qc_id')->latest();
    }

    public function pembangunanUnitUpah()
    {
        return $this->hasMany(PembangunanUnitUpah::class, 'pembangunan_unit_qc_id');
    }

    public function pembangunanUnitBahan()
    {
        return $this->hasMany(PembangunanUnitBahan::class, 'pembangunan_unit_qc_id');
    }

    public function returns()
    {
        return $this->hasMany(PembangunanUnitBarangReturn::class, 'pembangunan_unit_qc_id');
    }

    public function vendorOrders()
    {
        return $this->hasMany(PembangunanUnitVendorOrder::class, 'pembangunan_unit_qc_id')->latest('tanggal');
    }

    public function getPersentaseAttribute()
    {
        $tasks = $this->pembangunanUnitQcTask;
        $total = $tasks->count();
        if ($total == 0) return 0;

        $hasCustomBobot = $tasks->whereNotNull('bobot')->where('bobot', '>', 0)->count() > 0;
        if ($hasCustomBobot) {
            $totalBobotTasks = (float) $tasks->sum('bobot');
            $selesaiBobot = (float) $tasks->where('selesai', 1)->sum('bobot');
            $persen = $totalBobotTasks > 0 ? (($selesaiBobot / $totalBobotTasks) * 100) : $selesaiBobot;
            $rounded = (int) round($persen);
            if ($rounded >= 100 && $selesaiBobot < $totalBobotTasks) {
                $rounded = 99;
            }
            return min(100, $rounded);
        }

        $selesai = $tasks->where('selesai', 1)->count();
        $rounded = (int) round(($selesai / $total) * 100);
        if ($rounded >= 100 && $selesai < $total) {
            $rounded = 99;
        }
        return min(100, $rounded);
    }
}
