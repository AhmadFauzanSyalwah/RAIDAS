<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Struktur sama dengan SE/db_RAIDAS.sql, ditambah kolom waktu_diterima di
// pemantauan agar tabel riwayat bisa menampilkan waktu diambil dan diterima.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('operator', function (Blueprint $t) {
            $t->increments('id_operator');
            $t->string('nama_operator', 150);
            $t->string('username', 50)->unique();
            $t->string('password', 255);
        });

        Schema::create('perangkat_iot', function (Blueprint $t) {
            $t->increments('id_perangkat');
            $t->string('nama_perangkat', 100);
            $t->string('jenis_perangkat', 50)->nullable();
            $t->text('lokasi')->nullable();
            $t->string('status_perangkat', 50)->nullable();
        });

        Schema::create('permintaan_gambar', function (Blueprint $t) {
            $t->increments('id_permintaan');
            $t->timestamp('waktu_permintaan')->useCurrent();
            $t->string('status_permintaan', 50)->nullable();
            $t->unsignedInteger('id_operator')->nullable();
            $t->unsignedInteger('id_perangkat')->nullable();
            $t->foreign('id_operator')->references('id_operator')->on('operator')->nullOnDelete();
            $t->foreign('id_perangkat')->references('id_perangkat')->on('perangkat_iot')->cascadeOnDelete();
        });

        Schema::create('pemantauan', function (Blueprint $t) {
            $t->increments('id_pemantauan');
            $t->timestamp('waktu_pemantauan')->useCurrent()->index();
            $t->timestamp('waktu_diterima')->useCurrent();
            $t->string('jenis_pemantauan', 50)->nullable();
            $t->unsignedInteger('id_perangkat')->nullable();
            $t->unsignedInteger('id_permintaan')->nullable();
            $t->foreign('id_perangkat')->references('id_perangkat')->on('perangkat_iot')->cascadeOnDelete();
            $t->foreign('id_permintaan')->references('id_permintaan')->on('permintaan_gambar')->nullOnDelete();
        });

        Schema::create('data_sensor', function (Blueprint $t) {
            $t->increments('id_data');
            $t->float('ketinggian_air')->nullable();
            $t->float('tingkat_kekeruhan')->nullable();
            $t->float('pencahayaan')->nullable();
            $t->unsignedInteger('id_pemantauan')->nullable();
            $t->foreign('id_pemantauan')->references('id_pemantauan')->on('pemantauan')->cascadeOnDelete();
        });

        Schema::create('gambar', function (Blueprint $t) {
            $t->increments('id_gambar');
            $t->timestamp('waktu_pengambilan')->useCurrent();
            $t->text('path_gambar');
            $t->string('sumber_pengambilan', 100)->nullable();
            $t->unsignedInteger('id_pemantauan')->nullable();
            $t->foreign('id_pemantauan')->references('id_pemantauan')->on('pemantauan')->cascadeOnDelete();
        });

        Schema::create('penumpukan_sampah', function (Blueprint $t) {
            $t->increments('id_penumpukan');
            $t->integer('jumlah_objek')->nullable();
            $t->string('tingkat_penumpukan', 50)->nullable();
            $t->text('hasil_deteksi')->nullable();
            $t->float('confidence')->nullable();
            $t->unsignedInteger('id_gambar')->nullable()->unique();
            $t->foreign('id_gambar')->references('id_gambar')->on('gambar')->cascadeOnDelete();
        });

        Schema::create('status_kondisi', function (Blueprint $t) {
            $t->increments('id_status');
            $t->timestamp('waktu_status')->useCurrent();
            $t->string('status_kondisi', 50)->nullable();
            $t->text('keterangan')->nullable();
            $t->unsignedInteger('id_pemantauan')->nullable();
            $t->unsignedInteger('id_penumpukan')->nullable();
            $t->foreign('id_pemantauan')->references('id_pemantauan')->on('pemantauan')->cascadeOnDelete();
            $t->foreign('id_penumpukan')->references('id_penumpukan')->on('penumpukan_sampah')->nullOnDelete();
        });
    }

    public function down(): void
    {
        foreach (['status_kondisi', 'penumpukan_sampah', 'gambar', 'data_sensor', 'pemantauan', 'permintaan_gambar', 'perangkat_iot', 'operator'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
