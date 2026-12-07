<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pemantauan', function (Blueprint $table) {
            $table->index('waktu_pemantauan');
        });
    }

    public function down(): void
    {
        Schema::table('pemantauan', function (Blueprint $table) {
            $table->dropIndex(['waktu_pemantauan']);
        });
    }
};