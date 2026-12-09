<?php

namespace App\Support;

use App\Models\Redirect;
use App\Rules\SafeLinkUrl;

/**
 * Validation for redirect rows (22 §7.3-7.4, C20).
 *
 * old_url is a path (+ optional query) on this site. Duplicates are detected on the normalised hash;
 * a hash match with a different normalised form is a SHA-256 collision and is refused, never overwritten.
 */
final class RedirectRules
{
    public const STATUS_CODES = [
        301 => '301 — Pindah permanen',
        302 => '302 — Pindah sementara',
        410 => '410 — Sudah dihapus',
    ];

    /**
     * Paths the application itself needs; redirecting them could lock administrators out.
     *
     * @var list<string>
     */
    public const PROTECTED_PREFIXES = ['/admin', '/livewire', '/storage', '/build', '/up'];

    /**
     * Returns an Indonesian error message, or null when old_url is acceptable.
     */
    public static function oldUrlError(string $oldUrl): ?string
    {
        if (! str_starts_with($oldUrl, '/') || str_starts_with($oldUrl, '//') || str_contains($oldUrl, '\\')) {
            return 'URL lama harus berupa path di situs ini, diawali "/" (contoh: /buku-majalah/).';
        }
        if (preg_match('/[\s#]/', $oldUrl) === 1 || preg_match('/[\x00-\x1F\x7F]/', $oldUrl) === 1) {
            return 'URL lama tidak boleh mengandung spasi, karakter kontrol, atau anchor (#).';
        }
        if ($oldUrl === '/') {
            return 'Beranda tidak dapat dialihkan.';
        }

        $path = strtolower((string) parse_url($oldUrl, PHP_URL_PATH));
        foreach (self::PROTECTED_PREFIXES as $prefix) {
            if ($path === $prefix || str_starts_with($path, $prefix.'/')) {
                return "Path sistem {$prefix} tidak dapat dialihkan.";
            }
        }

        return null;
    }

    public static function newUrlError(string $oldUrl, string $newUrl): ?string
    {
        if (! SafeLinkUrl::isSafe($newUrl) || str_starts_with($newUrl, '#')) {
            return 'URL tujuan harus berupa path di situs ini (diawali "/") atau alamat http(s) lengkap.';
        }
        if (UrlNormalizer::normalize($newUrl) === UrlNormalizer::normalize($oldUrl)) {
            return 'URL tujuan sama dengan URL lama (redirect berulang).';
        }

        return null;
    }

    /**
     * Step 2-5 of 22 §7.4: the existing row with the same hash, if any, decides duplicate vs collision.
     */
    public static function duplicateError(string $oldUrl, string $method, ?int $ignoreId): ?string
    {
        $existing = Redirect::query()
            ->where('old_url_hash', UrlNormalizer::hash($oldUrl))
            ->where('method', $method)
            ->when($ignoreId !== null, fn ($query) => $query->whereKeyNot($ignoreId))
            ->first();

        if ($existing === null) {
            return null;
        }

        if (UrlNormalizer::normalize($existing->old_url) === UrlNormalizer::normalize($oldUrl)) {
            return "Redirect untuk URL ini sudah ada (tujuan: {$existing->new_url}).";
        }

        report(new \RuntimeException("Redirect hash collision between redirect #{$existing->id} and a new candidate URL."));

        return 'URL ini tidak dapat disimpan karena bentrok dengan redirect lain. Hubungi administrator teknis.';
    }
}
