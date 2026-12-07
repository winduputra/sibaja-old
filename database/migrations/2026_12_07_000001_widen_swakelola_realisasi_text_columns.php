<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class WidenSwakelolaRealisasiTextColumns extends Migration
{
    /**
     * Columns that can legitimately hold more than 255 characters coming from
     * the INAPROC API. Widening them prevents MySQL error 1406 ("Data too long
     * for column ...") during inaproc:sync-pencatatan-swakelola.
     */
    private const TEXT_COLUMNS = [
        'jenis_realisasi',
        'no_realisasi',
        'dok_realisasi',
        'nama_pelaksana',
        'nama_satker',
        'nama_ppk',
    ];

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (! Schema::hasTable('swakelola_realisasi') || DB::getDriverName() !== 'mysql') {
            return;
        }

        foreach (self::TEXT_COLUMNS as $column) {
            if (Schema::hasColumn('swakelola_realisasi', $column)) {
                DB::statement("ALTER TABLE `swakelola_realisasi` MODIFY `{$column}` TEXT NULL");
            }
        }

        if (Schema::hasColumn('swakelola_realisasi', 'ket_realisasi')) {
            DB::statement('ALTER TABLE `swakelola_realisasi` MODIFY `ket_realisasi` LONGTEXT NULL');
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        if (! Schema::hasTable('swakelola_realisasi') || DB::getDriverName() !== 'mysql') {
            return;
        }

        foreach (self::TEXT_COLUMNS as $column) {
            if (Schema::hasColumn('swakelola_realisasi', $column)) {
                DB::statement("ALTER TABLE `swakelola_realisasi` MODIFY `{$column}` VARCHAR(255) NULL");
            }
        }

        if (Schema::hasColumn('swakelola_realisasi', 'ket_realisasi')) {
            DB::statement('ALTER TABLE `swakelola_realisasi` MODIFY `ket_realisasi` TEXT NULL');
        }
    }
}
