<?php

namespace App\Console\Commands;

use App\Services\WordPressImporter;
use Illuminate\Console\Command;
use RuntimeException;

/**
 * Imports pages and posts from a WordPress WXR export file. Dry run unless --commit is given.
 * See App\Services\WordPressImporter for the safety rules (draft only, no overwrites, inactive redirects).
 */
class ImportWordPress extends Command
{
    protected $signature = 'app:import-wordpress
        {file : Path file ekspor WordPress (WXR .xml)}
        {--uploads= : Folder salinan lokal wp-content/uploads untuk gambar utama (opsional)}
        {--commit : Benar-benar menyimpan ke database (tanpa opsi ini hanya laporan)}';

    protected $description = 'Impor halaman dan artikel dari file ekspor WordPress sebagai draf (dry run kecuali --commit)';

    public function handle(WordPressImporter $importer): int
    {
        $commit = (bool) $this->option('commit');
        $uploads = $this->option('uploads');

        if ($uploads !== null && ! is_dir($uploads)) {
            $this->error("Folder uploads tidak ditemukan: {$uploads}");

            return self::FAILURE;
        }

        $this->line($commit ? 'Mode: SIMPAN ke database '.config('database.connections.'.config('database.default').'.database') : 'Mode: DRY RUN (tidak ada yang disimpan)');

        try {
            $report = $importer->import((string) $this->argument('file'), $commit, $uploads);
        } catch (RuntimeException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->table(['Hasil', 'Jumlah'], collect($report['counts'])->map(fn (int $count, string $label): array => [$label, $count])->values()->all());
        foreach ($report['notes'] as $note) {
            $this->line("- {$note}");
        }

        $this->info($commit
            ? 'Selesai. Semua konten berstatus draf dan redirect nonaktif: tinjau, terbitkan, lalu aktifkan redirect.'
            : 'Dry run selesai. Jalankan ulang dengan --commit untuk menyimpan.');

        return self::SUCCESS;
    }
}
