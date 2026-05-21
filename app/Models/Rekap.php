<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Helpers\MapelHelper;

/**
 * Model dinamis — table name berubah sesuai mapel.
 * Penggunaan:
 *   $model = Rekap::forMapel('Matematika');
 *   $rekap = $model->newQuery()->get();
 */
class Rekap extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'no_peserta', 'nama', 'kelas', 'jurusan',
        'nilai', 'jumlah_benar', 'jumlah_salah',
        'tidak_dijawab', 'pelanggaran', 'submitted_at',
    ];

    protected $casts = [
        'nilai'         => 'float',
        'submitted_at'  => 'datetime',
    ];

    public static function forMapel(string $mapel): self
    {
        $instance = new self();
        $instance->setTable('rekap_' . MapelHelper::toSlug($mapel));
        return $instance;
    }

    /**
     * Simpan satu rekap hasil ujian.
     */
    public static function simpan(string $mapel, array $data): self
    {
        $instance = self::forMapel($mapel);
        $record   = $instance->newInstance($data);
        $record->setTable('rekap_' . MapelHelper::toSlug($mapel));
        $record->save();
        return $record;
    }

    /**
     * Statistik nilai (min, max, avg) untuk satu mapel.
     */
    public static function statistik(string $mapel): array
    {
        $instance = self::forMapel($mapel);
        $stats = $instance->newQuery()->selectRaw(
            'MIN(nilai) as terendah, MAX(nilai) as tertinggi, AVG(nilai) as rata_rata, COUNT(*) as total_peserta'
        )->first();

        return $stats ? $stats->toArray() : [
            'terendah'      => 0,
            'tertinggi'     => 0,
            'rata_rata'     => 0,
            'total_peserta' => 0,
        ];
    }
}
