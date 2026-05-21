<?php

namespace App\Imports;

use App\Helpers\MapelHelper;
use App\Models\Soal;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;

/**
 * Import soal dari Excel/CSV.
 *
 * Format kolom (baris pertama = header):
 * No | Soal | Gambar | Opsi_A | Opsi_B | Opsi_C | Opsi_D | Opsi_E | Kunci
 */
class SoalImport implements ToCollection, WithHeadingRow
{
    private string $mapel;
    private int    $successCount = 0;
    private int    $failureCount = 0;
    private array  $errors = [];

    public function __construct(string $mapel)
    {
        $this->mapel = $mapel;
    }

    public function collection(Collection $rows): void
    {
        foreach ($rows as $index => $row) {
            $rowNum = $index + 2; // +2 karena baris 1 = header

            try {
                // Validasi kolom wajib
                if (empty($row['no']) || empty($row['soal']) || empty($row['kunci'])) {
                    $this->errors[] = "Baris {$rowNum}: Kolom No, Soal, dan Kunci wajib diisi.";
                    $this->failureCount++;
                    continue;
                }

                $kunci = strtoupper(trim($row['kunci']));
                if (!in_array($kunci, ['A', 'B', 'C', 'D', 'E'])) {
                    $this->errors[] = "Baris {$rowNum}: Kunci jawaban '{$row['kunci']}' tidak valid. Harus A/B/C/D/E.";
                    $this->failureCount++;
                    continue;
                }

                $instance = Soal::forMapel($this->mapel);
                $tableName = MapelHelper::soalTable($this->mapel);

                // Update jika nomor soal sudah ada, insert jika baru
                $existing = $instance->newQuery()->where('no', (int)$row['no'])->first();

                $data = [
                    'no'     => (int)$row['no'],
                    'soal'   => trim($row['soal']),
                    'gambar' => !empty($row['gambar']) ? trim($row['gambar']) : null,
                    'opsi_a' => trim($row['opsi_a'] ?? ''),
                    'opsi_b' => trim($row['opsi_b'] ?? ''),
                    'opsi_c' => trim($row['opsi_c'] ?? ''),
                    'opsi_d' => trim($row['opsi_d'] ?? ''),
                    'opsi_e' => trim($row['opsi_e'] ?? ''),
                    'kunci'  => $kunci,
                ];

                if ($existing) {
                    $existing->update($data);
                } else {
                    $newSoal = $instance->newInstance($data);
                    $newSoal->setTable($tableName);
                    $newSoal->save();
                }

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
