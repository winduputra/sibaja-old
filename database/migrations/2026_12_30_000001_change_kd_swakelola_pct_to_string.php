<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ChangeKdSwakelolaPctToString extends Migration
{
    /**
     * INAPROC now sends kd_swakelola_pct as a ULID-like string
     * (e.g. "01MAGJRNCS3Y5B15DHWM7NP322") instead of a numeric id. A BIGINT
     * column truncates it, causing MySQL error 1265 ("Data truncated for
     * column 'kd_swakelola_pct'") during inaproc:sync-pencatatan-swakelola.
     *
     * @var array<string, array{nullable: bool}>
     */
    private const TABLES = [
        'swakelola_realisasi' => ['nullable' => true],
        'swakelola_pencatatan' => ['nullable' => false],
    ];

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        $driver = DB::getDriverName();

        foreach (self::TABLES as $table => $options) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'kd_swakelola_pct')) {
                continue;
            }

            if ($driver === 'mysql') {
                $nullability = $options['nullable'] ? 'NULL' : 'NOT NULL';
                DB::statement("ALTER TABLE `{$table}` MODIFY `kd_swakelola_pct` VARCHAR(64) {$nullability}");
            } elseif ($driver === 'pgsql') {
                DB::statement("ALTER TABLE \"{$table}\" ALTER COLUMN \"kd_swakelola_pct\" TYPE VARCHAR(64) USING \"kd_swakelola_pct\"::text");
            }
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        $driver = DB::getDriverName();

        foreach (self::TABLES as $table => $options) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'kd_swakelola_pct')) {
                continue;
            }

            if ($driver === 'mysql') {
                DB::statement("ALTER TABLE `{$table}` MODIFY `kd_swakelola_pct` BIGINT NULL");
            } elseif ($driver === 'pgsql') {
                DB::statement("ALTER TABLE \"{$table}\" ALTER COLUMN \"kd_swakelola_pct\" TYPE BIGINT USING \"kd_swakelola_pct\"::bigint");
            }
        }
    }
}
