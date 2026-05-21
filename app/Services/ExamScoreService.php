<?php

namespace App\Services;

use App\Models\Soal;
use App\Models\Rekap;
use App\Models\Peserta;
use App\Models\Pelanggaran;
use App\Helpers\MapelHelper;

class ExamScoreService
{
    /**
     * Hitung dan simpan nilai ujian dari payload submit Flutter.
     *
     * @param string $noPeserta
     * @param string $mapel
     * @param array  $answers   Format: {"1": "A", "2": "C", "3": null, ...}
     * @param int    $sesiId
     * @return array  Hasil kalkulasi nilai
     */
    public function hitungDanSimpan(
        string $noPeserta,
        string $mapel,
        array  $answers,
        int    $sesiId
    ): array {
        // 1. Ambil semua kunci jawaban dari DB
        $kunciList = Soal::getAllWithKunciForMapel($mapel)
            ->keyBy('no')   // index by nomor soal
            ->map(fn($s) => $s->kunci);

        $totalSoal    = $kunciList->count();
        $benar        = 0;
        $salah        = 0;
        $tidakDijawab = 0;

        foreach ($kunciList as $no => $kunci) {
            $jawaban = $answers[(string)$no] ?? null;

            if ($jawaban === null || $jawaban === '') {
                $tidakDijawab++;
            } elseif (strtoupper($jawaban) === $kunci) {
                $benar++;
            } else {
                $salah++;
            }
        }

        // 2. Hitung nilai (skala 0–100)
        $nilai = $totalSoal > 0
            ? round(($benar / $totalSoal) * 100, 2)
            : 0;

        // 3. Hitung jumlah pelanggaran peserta
        $jumlahPelanggaran = Pelanggaran::countForPeserta($noPeserta, $mapel);

        // 4. Ambil data peserta
        $peserta = Peserta::find($noPeserta);

        // 5. Simpan ke tabel rekap_[mapel]
        Rekap::simpan($mapel, [
            'no_peserta'    => $noPeserta,
            'nama'          => $peserta?->nama ?? '-',
            'kelas'         => $peserta?->kelas ?? '-',
            'jurusan'       => $peserta?->jurusan ?? '-',
            'nilai'         => $nilai,
            'jumlah_benar'  => $benar,
            'jumlah_salah'  => $salah,
            'tidak_dijawab' => $tidakDijawab,
            'pelanggaran'   => $jumlahPelanggaran,
            'submitted_at'  => now(),
        ]);

        // 6. Update kolom nilai di tabel peserta
        if ($peserta) {
            $peserta->setNilai($mapel, $nilai);
        }

        return [
            'nilai'         => $nilai,
            'jumlah_benar'  => $benar,
            'jumlah_salah'  => $salah,
            'tidak_dijawab' => $tidakDijawab,
            'total_soal'    => $totalSoal,
            'pelanggaran'   => $jumlahPelanggaran,
        ];
    }
}
