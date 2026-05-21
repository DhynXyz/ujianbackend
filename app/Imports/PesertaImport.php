<?php

namespace App\Imports;

use App\Models\Peserta;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

/**
 * Import peserta dari Excel/CSV.
 *
 * Format kolom (baris pertama = header):
 * No Peserta | Nama | Kelas | Jurusan
 */
class PesertaImport implements ToCollection, WithHeadingRow
{
    private int   $successCount = 0;
    private int   $failureCount = 0;
    private array $errors = [];

    public function collection(Collection $rows): void
    {
        foreach ($rows as $index => $row) {
            $rowNum = $index + 2;

            try {
                $noPeserta = trim($row['no_peserta'] ?? $row['no peserta'] ?? '');
                $nama      = trim($row['nama'] ?? '');
                $kelas     = trim($row['kelas'] ?? '');
                $jurusan   = trim($row['jurusan'] ?? '');

                if (empty($noPeserta) || empty($nama) || empty($kelas) || empty($jurusan)) {
                    $this->errors[] = "Baris {$rowNum}: Semua kolom (No Peserta, Nama, Kelas, Jurusan) wajib diisi.";
                    $this->failureCount++;
                    continue;
                }

                Peserta::updateOrCreate(
                    ['no_peserta' => $noPeserta],
                    [
                        'nama'    => $nama,
                        'kelas'   => $kelas,
                        'jurusan' => $jurusan,
                    ]
                );

                $this->successCount++;

            } catch (\Exception $e) {
                $this->errors[] = "Baris {$rowNum}: " . $e->getMessage();
                $this->failureCount++;
            }
        }
    }

    public function getSuccessCount(): int  { return $this->successCount; }
    public function getFailureCount(): int  { return $this->failureCount; }
    public function getErrors(): array      { return $this->errors; }
}
