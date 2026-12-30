<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RealisasiRup extends Model
{
    protected $table = 'realisasi_rups';

    protected $guarded = [];

    protected $casts = [
        'nilai_pagu_perencanaan' => 'double',
        'nilai_realisasi' => 'double',
    ];
}
