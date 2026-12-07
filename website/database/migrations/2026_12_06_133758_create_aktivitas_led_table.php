<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('aktivitas_led', function (Blueprint $table) {
            $table->id();
            $table->string('mode_led', 20);
            $table->string('status_led', 10)->nullable();
            $table->string('sumber', 30)->default('mobile');
            $table->string('aktor', 100)->nullable();
            $table->timestamp('waktu_aktivitas')->useCurrent();

            $table->index('waktu_aktivitas');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aktivitas_led');
    }
};