<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('realisasi_rups', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('kode_rup')->unique();
            $table->string('tahun_anggaran');
            $table->string('kode_realisasi')->nullable();
            $table->string('status_rup')->nullable()->index();
            $table->string('tahapan_pengadaan')->nullable()->index();
            $table->string('metode_pengadaan')->nullable();
            $table->string('jenis_pengadaan')->nullable();
            $table->text('nama_paket')->nullable();
            $table->string('nama_satuan_kerja')->nullable();
            $table->string('nama_instansi')->nullable();
            $table->string('sumber_dana')->nullable();
            $table->double('nilai_pagu_perencanaan')->default(0);
            $table->double('nilai_realisasi')->default(0);
            $table->string('atensi')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('realisasi_rups');
    }
};
