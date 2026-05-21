<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Helpers\MapelHelper;
use App\Models\Soal;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use App\Imports\SoalImport;

class QuestionController extends Controller
{
    /**
     * GET /api/admin/questions/{mapel}
     * Daftar soal per mapel (termasuk kunci untuk admin)
     */
    public function index(string $mapel): JsonResponse
    {
        if (!MapelHelper::soalTableExists($mapel)) {
            return response()->json([
                'success' => false,
                'message' => "Mapel '{$mapel}' tidak ditemukan.",
            ], 404);
        }

        $soal = Soal::forMapel($mapel)
            ->newQuery()
            ->orderBy('no')
            ->get()
            ->makeVisible('kunci');

        return response()->json([
            'success' => true,
            'data'    => $soal,
            'total'   => $soal->count(),
            'mapel'   => $mapel,
        ]);
    }

    /**
     * POST /api/admin/questions
     * Body: { "mapel": "Matematika", "no": 1, "soal": "...", "opsi_a": "...", ..., "kunci": "A" }
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'mapel'  => 'required|string',
            'no'     => 'required|integer|min:1',
            'soal'   => 'required|string',
            'gambar' => 'nullable|string',
            'opsi_a' => 'required|string',
            'opsi_b' => 'required|string',
            'opsi_c' => 'required|string',
            'opsi_d' => 'required|string',
            'opsi_e' => 'required|string',
            'kunci'  => 'required|in:A,B,C,D,E',
        ]);

        if (!MapelHelper::soalTableExists($request->mapel)) {
            return response()->json([
                'success' => false,
                'message' => "Mapel '{$request->mapel}' tidak ditemukan.",
            ], 404);
        }

        $instance = Soal::forMapel($request->mapel);
        $soal = $instance->newInstance($request->only([
            'no', 'soal', 'gambar', 'opsi_a', 'opsi_b', 'opsi_c', 'opsi_d', 'opsi_e', 'kunci'
        ]));
        $soal->setTable(MapelHelper::soalTable($request->mapel));
        $soal->save();

        return response()->json([
            'success' => true,
            'message' => 'Soal berhasil ditambahkan.',
            'data'    => $soal->makeVisible('kunci'),
        ], 201);
    }

    /**
     * PUT /api/admin/questions/{mapel}/{id}
     */
    public function update(Request $request, string $mapel, int $id): JsonResponse
    {
        if (!MapelHelper::soalTableExists($mapel)) {
            return response()->json(['success' => false, 'message' => "Mapel '{$mapel}' tidak ditemukan."], 404);
        }

        $instance = Soal::forMapel($mapel);
        $soal = $instance->newQuery()->findOrFail($id);

        $request->validate([
            'no'     => 'sometimes|integer|min:1',
            'soal'   => 'sometimes|string',
            'gambar' => 'nullable|string',
            'opsi_a' => 'sometimes|string',
            'opsi_b' => 'sometimes|string',
            'opsi_c' => 'sometimes|string',
            'opsi_d' => 'sometimes|string',
            'opsi_e' => 'sometimes|string',
            'kunci'  => 'sometimes|in:A,B,C,D,E',
        ]);

        $soal->update($request->only([
            'no', 'soal', 'gambar', 'opsi_a', 'opsi_b', 'opsi_c', 'opsi_d', 'opsi_e', 'kunci'
        ]));

        return response()->json([
            'success' => true,
            'message' => 'Soal berhasil diperbarui.',
            'data'    => $soal->fresh()->makeVisible('kunci'),
        ]);
    }

    /**
     * DELETE /api/admin/questions/{mapel}/{id}
     */
    public function destroy(string $mapel, int $id): JsonResponse
    {
        if (!MapelHelper::soalTableExists($mapel)) {
            return response()->json(['success' => false, 'message' => "Mapel '{$mapel}' tidak ditemukan."], 404);
        }

        $instance = Soal::forMapel($mapel);
        $soal = $instance->newQuery()->findOrFail($id);
        $soal->delete();

        return response()->json([
            'success' => true,
            'message' => 'Soal berhasil dihapus.',
        ]);
    }

    /**
     * POST /api/admin/questions/import
     * Form-data: file (xlsx/csv), mapel (string)
     *
     * Template kolom: No | Soal | Gambar | Opsi_A | Opsi_B | Opsi_C | Opsi_D | Opsi_E | Kunci
     */
    public function import(Request $request): JsonResponse
    {
        $request->validate([
            'mapel' => 'required|string',
            'file'  => 'required|file|mimes:xlsx,xls,csv|max:10240',
        ]);

        if (!MapelHelper::soalTableExists($request->mapel)) {
            return response()->json([
                'success' => false,
                'message' => "Mapel '{$request->mapel}' tidak ditemukan.",
            ], 404);
        }

        $import = new SoalImport($request->mapel);
        Excel::import($import, $request->file('file'));

        return response()->json([
            'success' => true,
            'message' => 'Import soal selesai.',
            'data'    => [
                'mapel'    => $request->mapel,
                'berhasil' => $import->getSuccessCount(),
                'gagal'    => $import->getFailureCount(),
                'errors'   => $import->getErrors(),
            ],
        ]);
    }

    /**
     * POST /api/admin/questions/upload-image
     * Form-data: image (file gambar)
     * Mengembalikan nama file yang bisa diisi ke kolom 'gambar' soal.
     */
    public function uploadImage(Request $request): JsonResponse
    {
        $request->validate([
            'image' => 'required|image|mimes:jpg,jpeg,png,gif,webp|max:2048',
        ]);

        $fileName = time() . '_' . $request->file('image')->getClientOriginalName();
        $request->file('image')->storeAs('soal_images', $fileName, 'public');

        return response()->json([
            'success'    => true,
            'message'    => 'Gambar berhasil diupload.',
            'data'       => [
                'filename' => $fileName,
                'url'      => Storage::url("soal_images/{$fileName}"),
            ],
        ]);
    }

    /**
     * GET /api/admin/questions/template/{mapel}
     * Download template Excel untuk import soal
     */
    public function downloadTemplate(string $mapel): \Symfony\Component\HttpFoundation\BinaryFileResponse
    {
        return Excel::download(
            new \App\Exports\SoalTemplateExport(),
            "template_soal_{$mapel}.xlsx"
        );
    }
}
