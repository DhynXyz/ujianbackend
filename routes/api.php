<?php

use App\Http\Controllers\Auth\AdminAuthController;
use App\Http\Controllers\Auth\StudentAuthController;
use App\Http\Controllers\Admin\SessionController;
use App\Http\Controllers\Admin\ParticipantController;
use App\Http\Controllers\Admin\QuestionController;
use App\Http\Controllers\Admin\RecapController;
use App\Http\Controllers\Admin\MapelController;
use App\Http\Controllers\Exam\ExamController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes — Sistem Ujian Online
|--------------------------------------------------------------------------
|
| Semua route menggunakan prefix /api (dikonfigurasi di bootstrap/app.php)
|
*/

// ═══════════════════════════════════════════════════════════════════════════
// HEALTH CHECK
// ═══════════════════════════════════════════════════════════════════════════
Route::get('/health', fn() => response()->json([
    'status'  => 'ok',
    'service' => 'Ujian Online API',
    'version' => '1.0.0',
    'time'    => now()->toIso8601String(),
]));

// ═══════════════════════════════════════════════════════════════════════════
// PUBLIC — Soal Images (via API untuk CORS support)
// ═══════════════════════════════════════════════════════════════════════════
Route::get('/images/soal/{filename}', function (string $filename) {
    $path = storage_path("app/public/soal_images/{$filename}");
    if (!file_exists($path)) {
        abort(404);
    }
    return response()->file($path);
});

// ═══════════════════════════════════════════════════════════════════════════
// AUTH — ADMIN
// ═══════════════════════════════════════════════════════════════════════════
Route::prefix('admin')->group(function () {

    // Public: login
    Route::post('/login', [AdminAuthController::class, 'login']);

    // Protected: semua route admin lain
    Route::middleware('admin.auth')->group(function () {

        Route::post('/logout', [AdminAuthController::class, 'logout']);
        Route::get('/me',     [AdminAuthController::class, 'me']);

        // ─── Manajemen Mapel ───────────────────────────────────────────
        Route::prefix('mapel')->group(function () {
            Route::get('/',          [MapelController::class, 'index']);
            Route::post('/',         [MapelController::class, 'store']);
            Route::delete('/{slug}', [MapelController::class, 'destroy']);
        });

        // ─── Manajemen Sesi ────────────────────────────────────────────
        Route::prefix('sessions')->group(function () {
            Route::get('/',              [SessionController::class, 'index']);
            Route::post('/',             [SessionController::class, 'store']);
            Route::put('/{id}',          [SessionController::class, 'update']);
            Route::patch('/{id}/toggle', [SessionController::class, 'toggle']);
            Route::delete('/{id}',       [SessionController::class, 'destroy']);
        });

        // ─── Manajemen Peserta ─────────────────────────────────────────
        Route::prefix('participants')->group(function () {
            Route::get('/',                  [ParticipantController::class, 'index']);
            Route::post('/',                 [ParticipantController::class, 'store']);
            Route::put('/{noPeserta}',       [ParticipantController::class, 'update']);
            Route::delete('/{noPeserta}',    [ParticipantController::class, 'destroy']);
            Route::post('/import',           [ParticipantController::class, 'import']);
            Route::get('/template',          [ParticipantController::class, 'downloadTemplate']);
        });

        // ─── Manajemen Soal ────────────────────────────────────────────
        Route::prefix('questions')->group(function () {
            Route::get('/{mapel}',                [QuestionController::class, 'index']);
            Route::post('/',                      [QuestionController::class, 'store']);
            Route::put('/{mapel}/{id}',           [QuestionController::class, 'update']);
            Route::delete('/{mapel}/{id}',        [QuestionController::class, 'destroy']);
            Route::post('/import',                [QuestionController::class, 'import']);
            Route::post('/upload-image',          [QuestionController::class, 'uploadImage']);
            Route::get('/template/{mapel}',       [QuestionController::class, 'downloadTemplate']);
        });

        // ─── Rekap & Statistik ─────────────────────────────────────────
        Route::prefix('recap')->group(function () {
            Route::get('/{mapel}',               [RecapController::class, 'index']);
            Route::get('/{mapel}/stats',         [RecapController::class, 'stats']);
            Route::get('/{mapel}/export/excel',  [RecapController::class, 'exportExcel']);
            Route::get('/{mapel}/export/pdf',    [RecapController::class, 'exportPdf']);
        });

        // Log pelanggaran per peserta
        Route::get('/violations/{noPeserta}',    [RecapController::class, 'violations']);

    }); // end admin.auth
}); // end prefix admin

// ═══════════════════════════════════════════════════════════════════════════
// AUTH — SISWA + UJIAN
// ═══════════════════════════════════════════════════════════════════════════
Route::prefix('exam')->group(function () {

    // Public: login siswa (no_peserta + pin)
    Route::post('/login', [StudentAuthController::class, 'login']);

    // Protected: semua operasi ujian memerlukan token siswa
    Route::middleware('student.auth')->group(function () {

        // GET  /api/exam/questions   — Ambil semua soal (tanpa kunci)
        Route::get('/questions',   [ExamController::class, 'getQuestions']);

        // GET  /api/exam/time-left  — Sisa waktu ujian (untuk resume session)
        Route::get('/time-left',   [ExamController::class, 'timeLeft']);

        // POST /api/exam/submit     — Kirim semua jawaban sekaligus
        Route::post('/submit',     [ExamController::class, 'submit']);

        // POST /api/exam/violation  — Log pelanggaran anti-cheat
        Route::post('/violation',  [ExamController::class, 'logViolation']);

    }); // end student.auth
}); // end prefix exam
