<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Role;

class KpiKomponen extends Model
{
    protected $table = "kpi_komponen";

    protected $fillable = [
        'role_id',
        'nama_komponen',
        'bobot',
        'tipe_perhitungan',
        'is_target_nol_sempurna',
        'label_total',
        'label_tercapai',
        'label_tidak_tercapai',
        'is_active',
    ];

    protected $casts = [
        'is_target_nol_sempurna' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function role()
    {
        return $this->belongsTo(Role::class);
    }

    public function tasks()
    {
        return $this->hasMany(KpiTask::class, 'komponen_id');
    }
}
