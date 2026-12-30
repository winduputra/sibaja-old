<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('realisasi_pakets', function (Blueprint $table) {
            $table->id();
            $table->string('kode_paket')->unique();
            $table->bigInteger('kode_rup')->nullable()->index();
            $table->integer('tahun_anggaran')->index();
            $table->text('nama_paket')->nullable();
            $table->string('nama_satuan_kerja')->nullable();
            $table->string('nama_penyedia')->nullable();
            $table->string('status_paket')->nullable()->index();
            $table->string('tahapan_pengadaan')->nullable();
            $table->string('metode_pengadaan')->nullable()->index();
            $table->string('jenis_pengadaan')->nullable();
            $table->string('sumber_dana')->nullable();
            $table->string('sumber_transaksi')->nullable();
            $table->double('nilai_pagu')->default(0);
            $table->double('total_nilai')->default(0);
            $table->double('nilai_pdn')->default(0);
            $table->double('nilai_umk')->default(0);
            $table->string('is_tahun_jamak')->nullable();
            $table->string('informasi_tahun_jamak')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('realisasi_pakets');
    }
};
