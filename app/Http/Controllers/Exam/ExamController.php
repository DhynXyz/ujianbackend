<?php

namespace App\Http\Controllers\Exam;

use App\Http\Controllers\Controller;
use App\Models\Pelanggaran;
use App\Models\Sesi;
use App\Models\Soal;
use App\Services\ExamScoreService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class ExamController extends Controller
{
    public function __construct(private ExamScoreService $scoreService) {}

    /**
     * GET /api/exam/questions
     * Header: Authorization: Bearer {student_token}
     *
     * Mengembalikan SEMUA soal mapel sekaligus (tanpa kunci jawaban).
     * Flutter menyimpan ini ke cache lokal setelah login.
     */
    public function getQuestions(Request $request): JsonResponse
    {
        $peserta = $request->user();
        $sesi    = $this->getActiveSesiForPeserta($request);

        if (!$sesi) {
            return response()->json([
                'success' => false,
                'message' => 'Sesi ujian tidak ditemukan atau sudah tidak aktif.',
            ], 404);
        }

        // Pastikan tabel soal ada
        if (!\App\Helpers\MapelHelper::soalTableExists($sesi->mapel)) {
            return response()->json([
                'success' => false,
                'message' => 'Soal untuk mata pelajaran ini belum tersedia.',
            ], 404);
        }

        $soal = Soal::getAllForMapel($sesi->mapel);

        return response()->json([
            'success' => true,
            'data'    => [
                'mapel'  => $sesi->mapel,
                'soal'   => $soal,
                'total'  => $soal->count(),
            ],
        ]);
    }

    /**
     * GET /api/exam/time-left
     * Header: Authorization: Bearer {student_token}
     *
     * Mengembalikan sisa waktu dalam detik.
     * Flutter menggunakan ini untuk sinkronisasi timer saat resume session.
     */
    public function timeLeft(Request $request): JsonResponse
    {
        $peserta = $request->user();
        $sesi    = $this->getActiveSesiForPeserta($request);

        if (!$sesi) {
            return response()->json([
                'success' => false,
                'message' => 'Sesi tidak ditemukan.',
            ], 404);
        }

        $cacheKey  = "exam_start_{$sesi->id}_{$peserta->no_peserta}";
        $startedAt = Cache::get($cacheKey);

        if (!$startedAt) {
            return response()->json([
                'success' => false,
                'message' => 'Data waktu mulai tidak ditemukan. Silakan login ulang.',
            ], 404);
        }

        $durasiDetik = $sesi->durasi_menit * 60;
        $elapsed     = now()->diffInSeconds(\Carbon\Carbon::parse($startedAt));
        $sisaDetik   = max(0, $durasiDetik - $elapsed);

        return response()->json([
            'success' => true,
            'data'    => [
                'sisa_detik'    => $sisaDetik,
                'durasi_detik'  => $durasiDetik,
                'started_at'    => $startedAt,
            ],
        ]);
    }

    /**
     * POST /api/exam/submit
     * Header: Authorization: Bearer {student_token}
     * Body:
     * {
     *   "answers": { "1": "A", "2": "C", "3": null, "4": "B" }
     * }
     *
     * Ini adalah satu-satunya request jawaban ke server (cache-first architecture).
     * Server menghitung nilai, menyimpan rekap, dan menghapus token siswa.
     */
    public function submit(Request $request): JsonResponse
    {
        $request->validate([
            'answers'   => 'required|array',
            'answers.*' => 'nullable|string|in:A,B,C,D,E',
        ]);

        $peserta = $request->user();
        $sesi    = $this->getActiveSesiForPeserta($request);

        if (!$sesi) {
            return response()->json([
                'success' => false,
                'message' => 'Sesi sudah tidak aktif. Jawaban tidak dapat disimpan.',
            ], 403);
        }

        // Cek apakah sudah pernah submit
        $rekapTable = \App\Helpers\MapelHelper::rekapTable($sesi->mapel);
        $sudahSubmit = DB::table($rekapTable)
            ->where('no_peserta', $peserta->no_peserta)
            ->exists();

        if ($sudahSubmit) {
            return response()->json([
                'success' => false,
                'message' => 'Jawaban Anda sudah pernah dikumpulkan.',
            ], 409);
        }

        // Hitung nilai dan simpan rekap
        $hasil = $this->scoreService->hitungDanSimpan(
            $peserta->no_peserta,
            $sesi->mapel,
            $request->answers,
            $sesi->id
        );

        // Hapus token siswa (sesi selesai)
        $peserta->tokens()->delete();

        // Hapus cache waktu mulai
        $cacheKey = "exam_start_{$sesi->id}_{$peserta->no_peserta}";
        Cache::forget($cacheKey);

        return response()->json([
            'success' => true,
            'message' => 'Ujian berhasil dikumpulkan. Terima kasih!',
            'data'    => $hasil,
        ]);
    }

    /**
     * POST /api/exam/violation
     * Header: Authorization: Bearer {student_token}
     * Body: { "tipe": "tab_switch" }
     *
     * Log pelanggaran anti-cheat dari Flutter.
     */
    public function logViolation(Request $request): JsonResponse
    {
        $request->validate([
            'tipe' => 'required|string|in:' . implode(',', Pelanggaran::TYPES),
        ]);

        $peserta = $request->user();
        $sesi    = $this->getActiveSesiForPeserta($request);

        if (!$sesi) {
            return response()->json(['success' => false, 'message' => 'Sesi tidak aktif.'], 403);
        }

        Pelanggaran::create([
            'no_peserta' => $peserta->no_peserta,
            'mapel'      => $sesi->mapel,
            'tipe'       => $request->tipe,
            'timestamp'  => now(),
        ]);

        $total = Pelanggaran::countForPeserta($peserta->no_peserta, $sesi->mapel);

        return response()->json([
            'success' => true,
            'data'    => [
                'total_pelanggaran' => $total,
            ],
        ]);
    }

    /**
     * Ambil sesi aktif berdasarkan token siswa.
     * Token name format: "student-sesi-{sesi_id}"
     */
    private function getActiveSesiForPeserta(Request $request): ?Sesi
    {
        $token     = \Laravel\Sanctum\PersonalAccessToken::findToken($request->bearerToken());
        $tokenName = $token?->name ?? '';

        // Extract sesi_id dari token name
        if (preg_match('/student-sesi-(\d+)/', $tokenName, $matches)) {
            return Sesi::find($matches[1]);
        }

        return null;
    }
}
