<?php

namespace App\Exports;

use App\Helpers\MapelHelper;
use App\Models\Rekap;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class RekapExport implements FromCollection, WithHeadings, WithStyles, ShouldAutoSize
{
    public function __construct(private string $mapel) {}

    public function collection()
    {
        $instance = Rekap::forMapel($this->mapel);
        return $instance->newQuery()
            ->orderBy('nilai', 'desc')
            ->get()
            ->map(fn($r) => [
                $r->no_peserta,
                $r->nama,
                $r->kelas,
                $r->jurusan,
                $r->nilai,
                $r->jumlah_benar,
                $r->jumlah_salah,
                $r->tidak_dijawab,
                $r->pelanggaran,
                $r->submitted_at,
            ]);
    }

    public function headings(): array
    {
        return [
            'No Peserta', 'Nama', 'Kelas', 'Jurusan',
            'Nilai', 'Benar', 'Salah', 'Tidak Dijawab',
            'Pelanggaran', 'Waktu Submit',
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}
