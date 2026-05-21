<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Peserta;
use App\Models\Sesi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Laravel\Sanctum\HasApiTokens;

class StudentAuthController extends Controller
{
    /**
     * POST /api/exam/login
     * Body: { "no_peserta": "2024001", "pin": "123456" }
     *
     * Flow:
     * 1. Cari sesi berdasarkan PIN dan status aktif
     * 2. Validasi no_peserta terdaftar
     * 3. Cek apakah sudah pernah submit (rekap sudah ada)
     * 4. Buat token siswa dengan ability 'student'
     * 5. Kembalikan info sesi + token
     */
    public function login(Request $request): JsonResponse
    {
        $request->validate([
            'no_peserta' => 'required|string',
            'pin'        => 'required|string',
        ]);

        $noPeserta = trim($request->no_peserta);
        $pin       = trim($request->pin);

        // 1. Cari sesi aktif berdasarkan PIN
        $sesi = Sesi::findByPin($pin);

        if (!$sesi) {
            // Debug: cek apakah PIN ada tapi status nonaktif
            $sesiNonaktif = Sesi::where('pin', $pin)->first();
            \Illuminate\Support\Facades\Log::warning('Exam login failed — PIN', [
                'pin'          => $pin,
                'sesi_found'   => $sesiNonaktif ? 'yes (status=' . ($sesiNonaktif->status ? 'active' : 'inactive') . ')' : 'no',
            ]);

            return response()->json([
                'success' => false,
                'message' => $sesiNonaktif
                    ? 'Sesi ditemukan tetapi belum diaktifkan. Hubungi pengawas ujian.'
                    : 'PIN tidak valid atau sesi tidak aktif. Hubungi pengawas ujian.',
            ], 401);
        }

        // 2. Cek peserta terdaftar
        $peserta = Peserta::find($noPeserta);

        if (!$peserta) {
            \Illuminate\Support\Facades\Log::warning('Exam login failed — Peserta not found', [
                'no_peserta' => $noPeserta,
            ]);

            return response()->json([
                'success' => false,
                'message' => 'No. Peserta tidak ditemukan. Periksa kembali nomor Anda.',
            ], 401);
        }

        // 3. Cek apakah tabel rekap ada (guard: mapel di sesi harus valid)
        $rekapTable = \App\Helpers\MapelHelper::rekapTable($sesi->mapel);
        if (!\Illuminate\Support\Facades\Schema::hasTable($rekapTable)) {
            \Illuminate\Support\Facades\Log::error('Exam login — rekap table missing', [
                'mapel'       => $sesi->mapel,
                'rekap_table' => $rekapTable,
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Sesi ujian belum siap. Hubungi admin.',
            ], 500);
        }

        $sudahSubmit = \Illuminate\Support\Facades\DB::table($rekapTable)
            ->where('no_peserta', $request->no_peserta)
            ->exists();

        if ($sudahSubmit) {
            return response()->json([
                'success' => false,
                'message' => 'Anda sudah mengumpulkan ujian ' . $sesi->mapel . ' ini.',
                'data'    => ['sudah_submit' => true],
            ], 403);
        }

        // 4. Hapus token lama peserta untuk sesi ini (jika ada)
        // Token name kita gunakan untuk menyimpan sesi_id
        $peserta->tokens()
            ->where('name', 'like', "student-sesi-{$sesi->id}%")
            ->delete();

        // 5. Buat token baru
        $tokenResult = $peserta->createToken(
            "student-sesi-{$sesi->id}",
            ['student'],
        );
        $token = $tokenResult->plainTextToken;

        // 6. Simpan waktu mulai ujian di cache (untuk time-left endpoint)
        $cacheKey = "exam_start_{$sesi->id}_{$peserta->no_peserta}";
        if (!Cache::has($cacheKey)) {
            Cache::put($cacheKey, now()->toIso8601String(), $sesi->durasi_menit * 60 + 300);
        }

        return response()->json([
            'success' => true,
            'message' => 'Login berhasil. Selamat mengerjakan ujian.',
            'data'    => [
                'token'      => $token,
                'peserta'    => [
                    'no_peserta' => $peserta->no_peserta,
                    'nama'       => $peserta->nama,
                    'kelas'      => $peserta->kelas,
                    'jurusan'    => $peserta->jurusan,
                ],
                'sesi'       => [
                    'id'           => $sesi->id,
                    'mapel'        => $sesi->mapel,
                    'durasi_menit' => $sesi->durasi_menit,
                ],
                'started_at' => Cache::get($cacheKey),
            ],
        ]);
    }
}
