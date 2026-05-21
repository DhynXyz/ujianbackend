<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Helpers\MapelHelper;
use App\Models\Pelanggaran;
use App\Models\Rekap;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use Barryvdh\DomPDF\Facade\Pdf;

class RecapController extends Controller
{
    /**
     * GET /api/admin/recap/{mapel}
     * Rekap hasil ujian per mapel
     * Query: ?kelas=XII&jurusan=RPL&search=Ahmad
     */
    public function index(Request $request, string $mapel): JsonResponse
    {
        if (!MapelHelper::soalTableExists($mapel)) {
            return response()->json([
                'success' => false,
                'message' => "Mapel '{$mapel}' tidak ditemukan.",
            ], 404);
        }

        $rekapInstance = Rekap::forMapel($mapel);
        $query = $rekapInstance->newQuery();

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

        $rekap = $query->orderBy('nilai', 'desc')->get();

        return response()->json([
            'success' => true,
            'data'    => $rekap,
            'total'   => $rekap->count(),
            'mapel'   => $mapel,
        ]);
    }

    /**
     * GET /api/admin/recap/{mapel}/stats
     * Statistik: nilai min, max, rata-rata, distribusi
     */
    public function stats(string $mapel): JsonResponse
    {
        if (!MapelHelper::soalTableExists($mapel)) {
            return response()->json(['success' => false, 'message' => "Mapel '{$mapel}' tidak ditemukan."], 404);
        }

        $stats = Rekap::statistik($mapel);

        // Distribusi nilai: <60, 60-74, 75-84, 85-100
        $rekapTable = MapelHelper::rekapTable($mapel);
        $distribusi = [
            'kurang'  => \DB::table($rekapTable)->where('nilai', '<', 60)->count(),
            'cukup'   => \DB::table($rekapTable)->whereBetween('nilai', [60, 74.99])->count(),
            'baik'    => \DB::table($rekapTable)->whereBetween('nilai', [75, 84.99])->count(),
            'sangat_baik' => \DB::table($rekapTable)->where('nilai', '>=', 85)->count(),
        ];

        return response()->json([
            'success' => true,
            'data'    => array_merge($stats, ['distribusi' => $distribusi]),
        ]);
    }

    /**
     * GET /api/admin/recap/{mapel}/export/excel
     * Export rekap ke file Excel
     */
    public function exportExcel(string $mapel): \Symfony\Component\HttpFoundation\BinaryFileResponse
    {
        $slug = MapelHelper::toSlug($mapel);
        return Excel::download(
            new \App\Exports\RekapExport($mapel),
            "rekap_{$slug}_" . date('Ymd') . ".xlsx"
        );
    }

    /**
     * GET /api/admin/recap/{mapel}/export/pdf
     * Export rekap ke PDF
     */
    public function exportPdf(string $mapel): \Illuminate\Http\Response
    {
        $rekapInstance = Rekap::forMapel($mapel);
        $rekap  = $rekapInstance->newQuery()->orderBy('nilai', 'desc')->get();
        $stats  = Rekap::statistik($mapel);

        $pdf = Pdf::loadView('exports.rekap_pdf', [
            'mapel' => $mapel,
            'rekap' => $rekap,
            'stats' => $stats,
        ])->setPaper('a4', 'landscape');

        $slug = MapelHelper::toSlug($mapel);
        return $pdf->download("rekap_{$slug}_" . date('Ymd') . ".pdf");
    }

    /**
     * GET /api/admin/violations/{no_peserta}
     * Log pelanggaran anti-cheat peserta tertentu
     * Query: ?mapel=Matematika
     */
    public function violations(Request $request, string $noPeserta): JsonResponse
    {
        $query = Pelanggaran::where('no_peserta', $noPeserta);

        if ($request->filled('mapel')) {
            $query->where('mapel', $request->mapel);
        }

        $violations = $query->orderBy('timestamp', 'desc')->get();

        return response()->json([
            'success' => true,
            'data'    => $violations,
            'total'   => $violations->count(),
        ]);
    }
}
