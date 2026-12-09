<?php

namespace App\Console\Commands;

use App\Models\Media;
use App\Services\ActivityLogger;
use App\Services\MediaLibrary;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Removes files under media/ on the public disk that no media row references
 * (left behind when a file delete failed after the DB row was removed, 22 §5.3).
 *
 * Dry run by default; files are deleted only with --force, and only when older than the grace period.
 */
class PruneOrphanMedia extends Command
{
    protected $signature = 'app:prune-orphan-media
        {--force : Benar-benar menghapus file (tanpa opsi ini hanya laporan)}
        {--hours=24 : Hanya file yang lebih lama dari jumlah jam ini}';

    protected $description = 'Laporkan atau hapus file media publik yang tidak lagi tercatat di tabel media';

    public function handle(ActivityLogger $activityLogger): int
    {
        $disk = Storage::disk(MediaLibrary::DISK);
        $hours = max(1, (int) $this->option('hours'));
        $threshold = now()->subHours($hours)->getTimestamp();
        $known = Media::query()->where('disk', MediaLibrary::DISK)->pluck('path')->flip();

        $orphans = collect($disk->allFiles('media'))
            ->reject(fn (string $path): bool => $known->has($path))
            ->filter(fn (string $path): bool => $disk->lastModified($path) < $threshold)
            ->values();

        if ($orphans->isEmpty()) {
            $this->info('Tidak ada file yatim.');

            return self::SUCCESS;
        }

        $orphans->each(fn (string $path) => $this->line($path));

        if (! $this->option('force')) {
            $this->warn("{$orphans->count()} file yatim ditemukan (lebih lama dari {$hours} jam). Jalankan dengan --force untuk menghapus.");

            return self::SUCCESS;
        }

        $disk->delete($orphans->all());
        $activityLogger->log('media.orphans_pruned', properties: ['count' => $orphans->count(), 'paths' => $orphans->take(50)->all()]);
        $this->info("{$orphans->count()} file yatim dihapus.");

        return self::SUCCESS;
    }
}
