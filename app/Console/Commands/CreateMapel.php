<?php

namespace App\Console\Commands;

use App\Helpers\MapelHelper;
use Illuminate\Console\Command;

class CreateMapel extends Command
{
    protected $signature   = 'mapel:create {mapel : Nama mata pelajaran, contoh: "Kimia"}';
    protected $description = 'Buat tabel soal dan rekap untuk mata pelajaran baru';

    public function handle(): int
    {
        $mapel = $this->argument('mapel');
        $slug  = MapelHelper::toSlug($mapel);

        $this->info("Membuat tabel untuk mapel: {$mapel} (slug: {$slug})");

        if (MapelHelper::soalTableExists($mapel)) {
            $this->warn("Tabel soal_{$slug} sudah ada. Tidak ada yang dibuat.");
            return self::SUCCESS;
        }

        MapelHelper::createTablesForMapel($mapel);

        $this->info("✅ Tabel soal_{$slug} berhasil dibuat.");
        $this->info("✅ Tabel rekap_{$slug} berhasil dibuat.");
        $this->info("✅ Kolom nilai_{$slug} ditambahkan ke tabel peserta.");
        $this->line('');
        $this->info("Sekarang buat sesi ujian untuk mapel ini melalui:");
        $this->line("   POST /api/admin/sessions  { mapel: \"{$mapel}\", pin: \"XXXXXX\", durasi_menit: 90 }");

        return self::SUCCESS;
    }
}
