<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

/**
 * Migration ini membuat tabel soal dan rekap untuk setiap mata pelajaran awal.
 * Untuk menambah mapel baru di kemudian hari, gunakan:
 *   php artisan mapel:create "Nama Mapel"
 * atau via API: POST /api/admin/mapel
 */
return new class extends Migration
{
    /**
     * Daftar mata pelajaran awal.
     * Nama kolom nilai di tabel peserta menggunakan format: nilai_{slug}
     * Slug: huruf kecil, spasi → underscore, titik dihapus
     */
    private array $mapelList = [
        'Matematika',
        'B. Indonesia',
        'B. Inggris',
        'PKK',
    ];

    public function up(): void
    {
        foreach ($this->mapelList as $mapel) {
            $this->createSoalTable($mapel);
            $this->createRekapTable($mapel);
        }
    }

    public function down(): void
    {
        foreach ($this->mapelList as $mapel) {
            $slug = $this->toSlug($mapel);
            Schema::dropIfExists("soal_{$slug}");
            Schema::dropIfExists("rekap_{$slug}");
        }
    }

    public static function createSoalTable(string $mapel): void
    {
        $slug = self::staticToSlug($mapel);
        $tableName = "soal_{$slug}";

        if (Schema::hasTable($tableName)) return;

        Schema::create($tableName, function (Blueprint $table) use ($mapel) {
            $table->id();
            $table->integer('no');
            $table->text('soal');
            $table->string('gambar')->nullable();   // nama file gambar, nullable
            $table->string('opsi_a');
            $table->string('opsi_b');
            $table->string('opsi_c');
            $table->string('opsi_d');
            $table->string('opsi_e');
            $table->enum('kunci', ['A', 'B', 'C', 'D', 'E']);
            $table->timestamps();
            $table->unique('no');
        });
    }

    public static function createRekapTable(string $mapel): void
    {
        $slug = self::staticToSlug($mapel);
        $tableName = "rekap_{$slug}";

        if (Schema::hasTable($tableName)) return;

        Schema::create($tableName, function (Blueprint $table) {
            $table->id();
            $table->string('no_peserta', 20);
            $table->string('nama', 100);
            $table->string('kelas', 10);
            $table->string('jurusan', 50);
            $table->decimal('nilai', 5, 2);
            $table->integer('jumlah_benar');
            $table->integer('jumlah_salah');
            $table->integer('tidak_dijawab');
            $table->integer('pelanggaran')->default(0);
            $table->dateTime('submitted_at');
            $table->index('no_peserta');
        });
    }

    private function toSlug(string $mapel): string
    {
        return self::staticToSlug($mapel);
    }

    public static function staticToSlug(string $mapel): string
    {
        // "B. Indonesia" → "b_indonesia", "PKK" → "pkk"
        $slug = strtolower($mapel);
        $slug = str_replace(['. ', '.', ' '], ['_', '', '_'], $slug);
        $slug = preg_replace('/[^a-z0-9_]/', '', $slug);
        return $slug;
    }
};
