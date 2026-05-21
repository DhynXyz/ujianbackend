<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Laravel\Sanctum\HasApiTokens;

class Peserta extends Model
{
    use HasApiTokens;
    protected $table = 'peserta';
    protected $primaryKey = 'no_peserta';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'no_peserta',
        'nama',
        'kelas',
        'jurusan',
        'nilai_matematika',
        'nilai_b_indonesia',
        'nilai_b_inggris',
        'nilai_pkk',
    ];

    protected $casts = [
        'nilai_matematika'  => 'float',
        'nilai_b_indonesia' => 'float',
        'nilai_b_inggris'   => 'float',
        'nilai_pkk'         => 'float',
    ];

    /**
     * Set nilai untuk mapel tertentu secara dinamis.
     * Contoh: $peserta->setNilai('Matematika', 85.5)
     */
    public function setNilai(string $mapel, float $nilai): void
    {
        $column = 'nilai_' . \App\Helpers\MapelHelper::toSlug($mapel);

        // Hanya update jika kolom ada di tabel
        if (\Illuminate\Support\Facades\Schema::hasColumn('peserta', $column)) {
            $this->$column = $nilai;
            $this->save();
        }
    }
}
