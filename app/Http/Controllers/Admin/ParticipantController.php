<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Peserta;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use App\Imports\PesertaImport;

class ParticipantController extends Controller
{
    /**
     * GET /api/admin/participants
     * Query params: ?kelas=XII&jurusan=RPL&search=Ahmad
     */
    public function index(Request $request): JsonResponse
    {
        $query = Peserta::query();

        if ($request->filled('kelas')) {
            $query->where('kelas', $request->kelas);
        }
        if ($request->filled('jurusan')) {
            $query->where('jurusan', $request->jurusan);
        }
        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('no_peserta', 'like', "%{$request->search}%")
                  ->orWhere('nama', 'like', "%{$request->search}%");
            });
        }

        $peserta = $query->orderBy('no_peserta')->get();

        return response()->json([
            'success' => true,
            'data'    => $peserta,
            'total'   => $peserta->count(),
        ]);
    }

    /**
     * POST /api/admin/participants
     * Body: { "no_peserta": "2024001", "nama": "Ahmad", "kelas": "XII", "jurusan": "RPL" }
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'no_peserta' => 'required|string|max:20|unique:peserta,no_peserta',
            'nama'       => 'required|string|max:100',
            'kelas'      => 'required|string|max:10',
            'jurusan'    => 'required|string|max:50',
        ]);

        $peserta = Peserta::create($request->only(['no_peserta', 'nama', 'kelas', 'jurusan']));

        return response()->json([
            'success' => true,
            'message' => 'Peserta berhasil ditambahkan.',
            'data'    => $peserta,
        ], 201);
    }

    /**
     * PUT /api/admin/participants/{no_peserta}
     */
    public function update(Request $request, string $noPeserta): JsonResponse
    {
        $peserta = Peserta::findOrFail($noPeserta);

        $request->validate([
            'nama'    => 'sometimes|string|max:100',
            'kelas'   => 'sometimes|string|max:10',
            'jurusan' => 'sometimes|string|max:50',
        ]);

        $peserta->update($request->only(['nama', 'kelas', 'jurusan']));

        return response()->json([
            'success' => true,
            'message' => 'Data peserta berhasil diperbarui.',
            'data'    => $peserta->fresh(),
        ]);
    }

    /**
     * DELETE /api/admin/participants/{no_peserta}
     */
    public function destroy(string $noPeserta): JsonResponse
    {
        $peserta = Peserta::findOrFail($noPeserta);
        $peserta->delete();

        return response()->json([
            'success' => true,
            'message' => "Peserta {$noPeserta} berhasil dihapus.",
        ]);
    }

    /**
     * POST /api/admin/participants/import
     * Form-data: file (xlsx/csv)
     *
     * Kolom template: No Peserta | Nama | Kelas | Jurusan
     */
    public function import(Request $request): JsonResponse
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv|max:5120',
        ]);

        $import = new PesertaImport();
        Excel::import($import, $request->file('file'));

        return response()->json([
            'success'  => true,
            'message'  => "Import selesai.",
            'data'     => [
                'berhasil' => $import->getSuccessCount(),
                'gagal'    => $import->getFailureCount(),
                'errors'   => $import->getErrors(),
            ],
        ]);
    }

    /**
     * GET /api/admin/participants/template
     * Download template Excel untuk import peserta
     */
    public function downloadTemplate(): \Symfony\Component\HttpFoundation\BinaryFileResponse
    {
        return Excel::download(new \App\Exports\PesertaTemplateExport(), 'template_peserta.xlsx');
    }
}
