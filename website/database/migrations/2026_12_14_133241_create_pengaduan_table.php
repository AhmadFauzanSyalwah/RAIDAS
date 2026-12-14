<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengaduan', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->string('kategori', 50);
            $table->string('lokasi', 150)->default('Sekitar Perangkat RAIDAS');
            $table->text('deskripsi');
            $table->string('foto')->nullable();
            $table->string('status', 30)->default('Menunggu');
            $table->text('catatan_admin')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
            $table->index(['kategori', 'status']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengaduan');
    }
};