<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Helpers\MapelHelper;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

/**
 * Mengelola daftar mata pelajaran (mapel).
 * Saat mapel baru ditambahkan, sistem otomatis membuat:
 *  - Tabel soal_{slug}
 *  - Tabel rekap_{slug}
 *  - Kolom nilai_{slug} di tabel peserta
 */
class MapelController extends Controller
{
    /**
     * GET /api/admin/mapel
     * Daftar semua mapel yang tabelnya sudah ada
     */
    public function index(): JsonResponse
    {
        // Deteksi mapel dari nama tabel yang ada di DB
        $tables = Schema::getTableListing();
        $mapelList = [];

        foreach ($tables as $table) {
            if (str_starts_with($table, 'soal_')) {
                $slug  = substr($table, 5); // hapus prefix "soal_"
                $mapelList[] = [
                    'slug'        => $slug,
                    'table_soal'  => "soal_{$slug}",
                    'table_rekap' => "rekap_{$slug}",
                    'has_rekap'   => Schema::hasTable("rekap_{$slug}"),
                ];
            }
        }

        return response()->json([
            'success' => true,
            'data'    => $mapelList,
        ]);
    }

    /**
     * POST /api/admin/mapel
     * Body: { "mapel": "Kimia" }
     *
     * Otomatis buat tabel soal_kimia, rekap_kimia,
     * dan kolom nilai_kimia di tabel peserta.
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'mapel' => 'required|string|max:50',
        ]);

        $mapel = trim($request->mapel);
        $slug  = MapelHelper::toSlug($mapel);

        if (MapelHelper::soalTableExists($mapel)) {
            return response()->json([
                'success' => false,
                'message' => "Mapel '{$mapel}' sudah ada (tabel soal_{$slug} sudah tersedia).",
            ], 422);
        }

        MapelHelper::createTablesForMapel($mapel);

        return response()->json([
            'success' => true,
            'message' => "Mapel '{$mapel}' berhasil ditambahkan.",
            'data'    => [
                'mapel'       => $mapel,
                'slug'        => $slug,
                'table_soal'  => "soal_{$slug}",
                'table_rekap' => "rekap_{$slug}",
                'nilai_column'=> MapelHelper::toNilaiColumn($mapel),
            ],
        ], 201);
    }

    /**
     * DELETE /api/admin/mapel/{slug}
     * BERBAHAYA: Menghapus semua data soal dan rekap mapel!
     * Body: { "konfirmasi": "HAPUS" }
     */
    public function destroy(Request $request, string $slug): JsonResponse
    {
        $request->validate([
            'konfirmasi' => 'required|in:HAPUS',
        ]);

        // Reconstruct mapel name from slug (terbatas, hanya untuk validasi tabel)
        if (!Schema::hasTable("soal_{$slug}")) {
            return response()->json([
                'success' => false,
                'message' => "Mapel dengan slug '{$slug}' tidak ditemukan.",
            ], 404);
        }

        Schema::dropIfExists("soal_{$slug}");
        Schema::dropIfExists("rekap_{$slug}");

        // Hapus kolom nilai dari tabel peserta
        $nilaiColumn = "nilai_{$slug}";
        if (Schema::hasColumn('peserta', $nilaiColumn)) {
            Schema::table('peserta', function ($table) use ($nilaiColumn) {
                $table->dropColumn($nilaiColumn);
            });
        }

        return response()->json([
            'success' => true,
            'message' => "Mapel '{$slug}' dan semua datanya telah dihapus.",
        ]);
    }
}
