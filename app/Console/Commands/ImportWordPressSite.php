<?php

namespace App\Console\Commands;

use App\Services\WordPressSiteImporter;
use Illuminate\Console\Command;
use RuntimeException;

/**
 * Migrates the public WordPress site content into the CMS. Dry run unless --commit is given.
 * See App\Services\WordPressSiteImporter for the safety rules and config/wordpress_import.php for the map.
 */
class ImportWordPressSite extends Command
{
    protected $signature = 'app:import-wordpress-site
        {--fetch : Unduh ulang snapshot dari REST API publik WordPress (hanya GET, tidak mengubah WordPress)}
        {--ca-bundle= : File CA bundle untuk verifikasi HTTPS bila PHP belum punya (verifikasi tidak pernah dimatikan)}
        {--commit : Simpan ke database (tanpa opsi ini hanya laporan dry run)}
        {--publish : Konten langsung terbit dan redirect aktif (default: draf dan redirect nonaktif)}';

    protected $description = 'Migrasi konten website WordPress (snapshot REST API) ke CMS; dry run kecuali --commit';

    public function handle(WordPressSiteImporter $importer): int
    {
        try {
            if ($this->option('fetch')) {
                $this->line('Mengambil snapshot dari '.config('wordpress_import.source_url').' (hanya baca)...');
                $fetch = $importer->fetch($this->option('ca-bundle') ?: null);
                $this->table(['Koleksi', 'Jumlah'], collect($fetch['collections'])->map(fn (int $count, string $name): array => [$name, $count])->values()->all());
                $this->line("Upload: {$fetch['downloads']['ok']} diunduh, {$fetch['downloads']['already']} sudah ada, {$fetch['downloads']['failed']} gagal.");
                foreach ($fetch['failed'] as $url) {
                    $this->warn("  gagal: {$url}");
                }
            }

            $commit = (bool) $this->option('commit');
            $this->line($commit
                ? 'Mode: SIMPAN ke database '.config('database.connections.'.config('database.default').'.database')
                : 'Mode: DRY RUN (tidak ada yang disimpan)');

            $result = $importer->import($commit, (bool) $this->option('publish'));
        } catch (RuntimeException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->table(['Status | Jenis', 'Jumlah'], collect($result['summary'])->map(fn (int $count, string $label): array => [$label, $count])->values()->all());
        foreach ($result['entries'] as $entry) {
            if (in_array($entry['status'], [WordPressSiteImporter::FAILED, WordPressSiteImporter::NEEDS_OWNER_REVIEW], true)) {
                $this->line("- [{$entry['status']}] {$entry['type']}: {$entry['source']} — {$entry['note']}");
            }
        }
        $this->info('Log lengkap: '.$result['log']);

        return self::SUCCESS;
    }
}
