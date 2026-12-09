<?php

namespace App\Support;

use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;

/**
 * Slug rules shared by content modules (05:13-17, 17:117-121).
 * The UNIQUE check deliberately includes soft-deleted rows: a deleted record keeps its slug reserved,
 * so a restore can never collide with an active record.
 */
final class ContentSlug
{
    public const PATTERN = '/^[a-z0-9]+(?:-[a-z0-9]+)*$/';

    /**
     * Top-level paths used by public/system routes (03:3-19). Pages live at /{slug}, so these are reserved.
     *
     * @var list<string>
     */
    public const RESERVED_TOP_LEVEL = [
        'admin', 'api', 'build', 'storage', 'livewire', 'up', 'login', 'logout',
        'produk', 'manufaktur', 'berita', 'galeri', 'kontak', 'rfq', 'cari', 'sitemap', 'robots',
    ];

    public static function make(string $source): string
    {
        return Str::limit(Str::slug($source), 191, '');
    }

    /**
     * @return list<mixed>
     */
    public static function rules(string $table, ?int $ignoreId = null, bool $topLevel = false): array
    {
        return array_values(array_filter([
            'required',
            'string',
            'max:191',
            'regex:'.self::PATTERN,
            self::unique($table, $ignoreId),
            $topLevel ? Rule::notIn(self::RESERVED_TOP_LEVEL) : null,
        ]));
    }

    /**
     * @return array<string, string>
     */
    public static function messages(string $field = 'slug'): array
    {
        return [
            "{$field}.required" => 'Slug wajib diisi.',
            "{$field}.regex" => 'Slug hanya boleh huruf kecil, angka, dan tanda hubung (contoh: tentang-kami).',
            "{$field}.unique" => 'Slug sudah dipakai, termasuk oleh konten yang dihapus. Gunakan slug lain.',
            "{$field}.not_in" => 'Slug ini dipakai oleh halaman sistem. Gunakan slug lain.',
            "{$field}.max" => 'Slug maksimal 191 karakter.',
        ];
    }

    private static function unique(string $table, ?int $ignoreId): Unique
    {
        return Rule::unique($table, 'slug')->ignore($ignoreId);
    }
}
