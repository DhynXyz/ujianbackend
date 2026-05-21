<?php

use Illuminate\Support\Facades\Route;

// Web routes kosong — hanya API yang digunakan
Route::get('/', fn() => response()->json([
    'app'     => 'Ujian Online API',
    'version' => '1.0.0',
    'docs'    => url('/api/health'),
]));
