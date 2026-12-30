<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RupPaketPenyedia extends Model
{
    protected $table = 'rup_paket_penyedias';

    protected $guarded = [];

    protected $casts = [
        'pagu' => 'double',
        'status_aktif_rup' => 'boolean',
        'status_delete_rup' => 'boolean',
        'status_dikecualikan' => 'boolean',
        'tgl_awal_pemilihan' => 'date',
        'tgl_akhir_pemilihan' => 'date',
        'tgl_awal_kontrak' => 'date',
        'tgl_akhir_kontrak' => 'date',
        'tgl_buat_paket' => 'date',
        'tgl_pengumuman_paket' => 'datetime',
    ];
}
