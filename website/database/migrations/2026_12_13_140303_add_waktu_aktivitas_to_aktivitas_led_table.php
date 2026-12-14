<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('aktivitas_led', function (Blueprint $table) {
            if (!Schema::hasColumn('aktivitas_led', 'waktu_aktivitas')) {
                $table->timestamp('waktu_aktivitas')->useCurrent()->index();
            }
            if (!Schema::hasColumn('aktivitas_led', 'status')) {
                $table->string('status')->nullable();
            }
            if (!Schema::hasColumn('aktivitas_led', 'sumber')) {
                $table->string('sumber')->nullable();
            }
            if (!Schema::hasColumn('aktivitas_led', 'keterangan')) {
                $table->text('keterangan')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('aktivitas_led', function (Blueprint $table) {
            $table->dropColumn(['waktu_aktivitas', 'status', 'sumber', 'keterangan']);
        });
    }
};