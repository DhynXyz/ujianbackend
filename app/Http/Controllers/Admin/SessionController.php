<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Sesi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SessionController extends Controller
{
    /**
     * GET /api/admin/sessions
     * Daftar semua sesi ujian
     */
    public function index(): JsonResponse
    {
        $sesi = Sesi::orderBy('created_at', 'desc')->get();

        return response()->json([
            'success' => true,
            'data'    => $sesi,
        ]);
    }

    /**
     * POST /api/admin/sessions
     * Body: { "mapel": "Matematika", "pin": "123456", "durasi_menit": 90 }
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'mapel'        => 'required|string|max:50',
            'pin'          => 'required|string|size:6|unique:sesi,pin',
            'durasi_menit' => 'required|integer|min:1|max:480',
        ]);

        // Pastikan tabel soal untuk mapel ini sudah ada
        if (!\App\Helpers\MapelHelper::soalTableExists($request->mapel)) {
            return response()->json([
                'success' => false,
                'message' => "Tabel soal untuk mapel '{$request->mapel}' belum ada. Tambahkan mapel terlebih dahulu via POST /api/admin/mapel.",
            ], 422);
        }

        $sesi = Sesi::create([
            'mapel'        => $request->mapel,
            'pin'          => $request->pin,
            'durasi_menit' => $request->durasi_menit,
            'status'       => false,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Sesi berhasil dibuat.',
            'data'    => $sesi,
        ], 201);
    }

    /**
     * PUT /api/admin/sessions/{id}
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $sesi = Sesi::findOrFail($id);

        $request->validate([
            'mapel'        => 'sometimes|string|max:50',
            'pin'          => "sometimes|string|size:6|unique:sesi,pin,{$id}",
            'durasi_menit' => 'sometimes|integer|min:1|max:480',
        ]);

        $sesi->update($request->only(['mapel', 'pin', 'durasi_menit']));

        return response()->json([
            'success' => true,
            'message' => 'Sesi berhasil diperbarui.',
            'data'    => $sesi->fresh(),
        ]);
    }

    /**
     * PATCH /api/admin/sessions/{id}/toggle
     * Toggle status aktif/nonaktif
     */
    public function toggle(int $id): JsonResponse
    {
        $sesi = Sesi::findOrFail($id);
        $sesi->status = !$sesi->status;
        $sesi->save();

        $statusLabel = $sesi->status ? 'AKTIF' : 'NONAKTIF';

        return response()->json([
            'success' => true,
            'message' => "Sesi '{$sesi->mapel}' sekarang {$statusLabel}.",
            'data'    => [
                'id'     => $sesi->id,
                'mapel'  => $sesi->mapel,
                'status' => $sesi->status,
                'pin'    => $sesi->pin,
            ],
        ]);
    }

    /**
     * DELETE /api/admin/sessions/{id}
     */
    public function destroy(int $id): JsonResponse
    {
        $sesi = Sesi::findOrFail($id);

        // Nonaktifkan dulu sebelum hapus untuk keamanan
        if ($sesi->status) {
            return response()->json([
                'success' => false,
                'message' => 'Nonaktifkan sesi terlebih dahulu sebelum menghapus.',
            ], 422);
        }

        $sesi->delete();

        return response()->json([
            'success' => true,
            'message' => 'Sesi berhasil dihapus.',
        ]);
    }
}
