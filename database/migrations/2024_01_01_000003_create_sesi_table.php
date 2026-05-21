<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sesi', function (Blueprint $table) {
            $table->id();
            $table->string('mapel', 50);          // 'Matematika', 'B. Indonesia', dll.
            $table->string('pin', 6)->unique();    // PIN unik per sesi
            $table->integer('durasi_menit');
            $table->boolean('status')->default(false); // false = nonaktif
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sesi');
    }
};
