<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RealisasiPaket extends Model
{
    protected $table = 'realisasi_pakets';

    protected $guarded = [];

    protected $casts = [
        'nilai_pagu' => 'double',
        'total_nilai' => 'double',
        'nilai_pdn' => 'double',
        'nilai_umk' => 'double',
    ];
}
