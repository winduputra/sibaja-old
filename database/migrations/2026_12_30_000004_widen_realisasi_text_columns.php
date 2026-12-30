<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        // kode_realisasi bisa berisi banyak kode digabung koma (satu RUP -> banyak paket)
        DB::statement('ALTER TABLE realisasi_rups MODIFY kode_realisasi TEXT NULL');

        // nama_penyedia bisa berisi daftar penyedia digabung koma (khususnya paket swakelola)
        DB::statement('ALTER TABLE realisasi_pakets MODIFY nama_penyedia TEXT NULL');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE realisasi_rups MODIFY kode_realisasi VARCHAR(255) NULL');
        DB::statement('ALTER TABLE realisasi_pakets MODIFY nama_penyedia VARCHAR(255) NULL');
    }
};
