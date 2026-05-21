<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class StudentAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();

        if (!$token) {
            return response()->json([
                'success' => false,
                'message' => 'Token tidak ditemukan. Silakan login kembali.',
            ], 401);
        }

        $accessToken = \Laravel\Sanctum\PersonalAccessToken::findToken($token);

        if (!$accessToken || !$accessToken->tokenable) {
            return response()->json([
                'success' => false,
                'message' => 'Token tidak valid atau sesi sudah berakhir.',
            ], 401);
        }

        // Pastikan tokenable adalah Peserta
        if (!($accessToken->tokenable instanceof \App\Models\Peserta)) {
            return response()->json([
                'success' => false,
                'message' => 'Akses ditolak.',
            ], 403);
        }

        // Cek ability token: harus punya ability 'student'
        if (!$accessToken->can('student')) {
            return response()->json([
                'success' => false,
                'message' => 'Token tidak memiliki hak akses ujian.',
            ], 403);
        }

        // Set peserta + metadata sesi ke request
        $request->setUserResolver(fn() => $accessToken->tokenable);
        $request->merge([
            '_sesi_id' => $accessToken->name, // kita simpan sesi_id di name field
        ]);

        return $next($request);
    }
}
