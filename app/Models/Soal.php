<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Helpers\MapelHelper;

/**
 * Model dinamis — table name berubah sesuai mapel.
 * Penggunaan:
 *   $model = Soal::forMapel('Matematika');
 *   $soal  = $model->all();
 */
class Soal extends Model
{
    protected $fillable = [
        'no', 'soal', 'gambar',
        'opsi_a', 'opsi_b', 'opsi_c', 'opsi_d', 'opsi_e',
        'kunci',
    ];

    protected $hidden = [
        'kunci',  // Kunci TIDAK dikirim ke siswa
    ];

    /**
     * Buat instance model dengan table dinamis untuk mapel tertentu.
     */
    public static function forMapel(string $mapel): self
    {
        $instance = new self();
        $instance->setTable('soal_' . MapelHelper::toSlug($mapel));
        return $instance;
    }

    /**
     * Ambil semua soal untuk mapel tertentu (tanpa kunci jawaban).
     */
    public static function getAllForMapel(string $mapel): \Illuminate\Database\Eloquent\Collection
    {
        return self::forMapel($mapel)
            ->newQuery()
            ->orderBy('no')
            ->get();
    }

    /**
     * Ambil soal beserta kunci (untuk koreksi di server setelah submit).
     */
    public static function getAllWithKunciForMapel(string $mapel): \Illuminate\Database\Eloquent\Collection
    {
        $instance = new self();
        $instance->setTable('soal_' . MapelHelper::toSlug($mapel));

        return $instance->newQuery()
            ->select('no', 'kunci')
            ->orderBy('no')
            ->get()
            ->makeVisible('kunci');
    }
}
