<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Sesi extends Model
{
    protected $table = 'sesi';

    protected $fillable = [
        'mapel',
        'pin',
        'durasi_menit',
        'status',
    ];

    protected $casts = [
        'status'       => 'boolean',
        'durasi_menit' => 'integer',
    ];

    /**
     * Scope: hanya sesi yang aktif
     */
    public function scopeAktif($query)
    {
        return $query->where('status', true);
    }

    /**
     * Cari sesi berdasarkan PIN dan pastikan aktif
     */
    public static function findByPin(string $pin): ?self
    {
        return self::where('pin', $pin)->where('status', true)->first();
    }
}
