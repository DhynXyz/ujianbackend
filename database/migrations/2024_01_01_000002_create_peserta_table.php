<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('peserta', function (Blueprint $table) {
            $table->string('no_peserta', 20)->primary();
            $table->string('nama', 100);
            $table->string('kelas', 10);
            $table->string('jurusan', 50);
            // Nilai per mata pelajaran — null sampai submit
            $table->decimal('nilai_matematika', 5, 2)->nullable();
            $table->decimal('nilai_b_indonesia', 5, 2)->nullable();
            $table->decimal('nilai_b_inggris', 5, 2)->nullable();
            $table->decimal('nilai_pkk', 5, 2)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('peserta');
    }
};
