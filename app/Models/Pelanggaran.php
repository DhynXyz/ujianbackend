<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pelanggaran extends Model
{
    protected $table = 'pelanggaran';
    public $timestamps = false;

    protected $fillable = [
        'no_peserta',
        'mapel',
        'tipe',
        'timestamp',
    ];

    protected $casts = [
        'timestamp' => 'datetime',
    ];

    /**
     * Tipe-tipe pelanggaran yang dikenal sistem.
     */
    const TYPES = [
        'tab_switch',       // Web: pindah tab
        'window_blur',      // Web: kehilangan fokus window
        'fullscreen_exit',  // Web/Android: keluar fullscreen
        'app_minimized',    // Android: app diminimalkan
        'app_paused',       // Android: AppLifecycleState.paused
        'split_screen',     // Android: ukuran window terlalu kecil
    ];

    /**
     * Hitung total pelanggaran peserta untuk satu mapel.
     */
    public static function countForPeserta(string $noPeserta, string $mapel): int
    {
        return self::where('no_peserta', $noPeserta)
            ->where('mapel', $mapel)
            ->count();
    }
}
