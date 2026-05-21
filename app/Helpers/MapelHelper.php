<?php

namespace App\Helpers;

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;

class MapelHelper
{
    /**
     * Konversi nama mapel ke slug untuk nama tabel.
     * "B. Indonesia" → "b_indonesia"
     * "PKK"          → "pkk"
     */
    public static function toSlug(string $mapel): string
    {
        $slug = strtolower($mapel);
        $slug = str_replace(['. ', '.', ' '], ['_', '', '_'], $slug);
        $slug = preg_replace('/[^a-z0-9_]/', '', $slug);
        return $slug;
    }

    /**
     * Nama kolom nilai di tabel peserta.
     * "Matematika" → "nilai_matematika"
     */
    public static function toNilaiColumn(string $mapel): string
    {
        return 'nilai_' . self::toSlug($mapel);
    }

    /**
     * Nama tabel soal untuk mapel tertentu.
     */
    public static function soalTable(string $mapel): string
    {
        return 'soal_' . self::toSlug($mapel);
    }

    /**
     * Nama tabel rekap untuk mapel tertentu.
     */
    public static function rekapTable(string $mapel): string
    {
        return 'rekap_' . self::toSlug($mapel);
    }

    /**
     * Buat tabel soal dan rekap untuk mapel baru.
     * Dipanggil oleh MapelController saat admin tambah mapel baru.
     */
    public static function createTablesForMapel(string $mapel): void
    {
        $soalTable  = self::soalTable($mapel);
        $rekapTable = self::rekapTable($mapel);

        // Buat tabel soal jika belum ada
        if (!Schema::hasTable($soalTable)) {
            Schema::create($soalTable, function (Blueprint $table) {
                $table->id();
                $table->integer('no');
                $table->text('soal');
                $table->string('gambar')->nullable();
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

        // Buat tabel rekap jika belum ada
        if (!Schema::hasTable($rekapTable)) {
            Schema::create($rekapTable, function (Blueprint $table) {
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

        // Tambahkan kolom nilai ke tabel peserta jika belum ada
        $nilaiColumn = self::toNilaiColumn($mapel);
        if (!Schema::hasColumn('peserta', $nilaiColumn)) {
            Schema::table('peserta', function (Blueprint $table) use ($nilaiColumn) {
                $table->decimal($nilaiColumn, 5, 2)->nullable()->after('jurusan');
            });
        }
    }

    /**
     * Hapus semua tabel dan kolom terkait mapel.
     * Digunakan saat admin menghapus mapel (dengan konfirmasi).
     */
    public static function dropTablesForMapel(string $mapel): void
    {
        Schema::dropIfExists(self::soalTable($mapel));
        Schema::dropIfExists(self::rekapTable($mapel));

        $nilaiColumn = self::toNilaiColumn($mapel);
        if (Schema::hasColumn('peserta', $nilaiColumn)) {
            Schema::table('peserta', function (Blueprint $table) use ($nilaiColumn) {
                $table->dropColumn($nilaiColumn);
            });
        }
    }

    /**
     * Cek apakah tabel soal untuk mapel sudah ada.
     */
    public static function soalTableExists(string $mapel): bool
    {
        return Schema::hasTable(self::soalTable($mapel));
    }
}
