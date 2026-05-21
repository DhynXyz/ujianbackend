<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pelanggaran', function (Blueprint $table) {
            $table->id();
            $table->string('no_peserta', 20);
            $table->string('mapel', 50);
            // Tipe: tab_switch, app_minimized, split_screen, fullscreen_exit, window_blur
            $table->string('tipe', 50);
            $table->dateTime('timestamp');
            $table->index('no_peserta');
            $table->index('mapel');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pelanggaran');
    }
};
