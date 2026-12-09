<?php

namespace App\Services;

use App\Models\Media;
use App\Models\Setting;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Home page section "Keunggulan Layanan" (D126): heading, subheading and an ordered list of cards.
 *
 * Stored as one JSON row in the existing `settings` table (no new table). The row is outside
 * SettingsCatalog, so it never appears on the Settings form. Card images reference Media ids;
 * MediaLibrary::usages() reads them so an image in use cannot be deleted.
 */
class HomeAdvantages
{
    public const SETTING_KEY = 'home_advantages';

    public const MAX_CARDS = 12;

    private const CACHE_KEY = 'home_advantages.content';

    /**
     * Owner-supplied text used until the section is first saved from the CMS.
     *
     * @var array{heading: string, subheading: string, cards: list<array{media_id: null, title: string, text: string}>}
     */
    private const DEFAULTS = [
        'heading' => 'Keunggulan Layanan Produksi Cetak Kami',
        'subheading' => 'Kami berkomitmen memberikan layanan produksi cetak terbaik dengan mengutamakan kualitas, ketepatan, dan efisiensi melalui:',
        'cards' => [
            ['media_id' => null, 'title' => 'SDM Profesional', 'text' => 'Tenaga kerja profesional dan terlatih untuk menghasilkan produk cetak berkualitas.'],
            ['media_id' => null, 'title' => 'Mesin Cetak Lengkap', 'text' => 'Dukungan mesin cetak lengkap untuk menangani berbagai kebutuhan percetakan.'],
            ['media_id' => null, 'title' => 'Produksi Tepat Waktu', 'text' => 'Perencanaan produksi yang terarah untuk memastikan pesanan selesai tepat waktu.'],
            ['media_id' => null, 'title' => 'Solusi Terbaik', 'text' => 'Solusi bahan dan ukuran cetak yang tepat untuk hasil optimal dan efisien.'],
            ['media_id' => null, 'title' => 'Harga Kompetitif', 'text' => 'Harga bersaing dengan mengutamakan efisiensi mesin dan penggunaan bahan baku.'],
        ],
    ];

    /**
     * @return array{heading: string, subheading: string, cards: list<array{media_id: ?int, title: string, text: string}>}
     */
    public function content(): array
    {
        $stored = Cache::rememberForever(self::CACHE_KEY, function (): ?array {
            $value = Setting::query()->where('key_name', self::SETTING_KEY)->value('value');
            $decoded = is_string($value) ? json_decode($value, true) : null;

            return is_array($decoded) ? $decoded : null;
        });

        return $stored === null ? self::DEFAULTS : $this->normalise($stored);
    }

    /**
     * Content for the public page, with each card's Media model (null when the card has no image
     * or the image no longer exists).
     *
     * @return array{heading: string, subheading: string, cards: list<array{title: string, text: string, media: ?Media}>}
     */
    public function forDisplay(): array
    {
        $content = $this->content();
        /** @var Collection<int, Media> $media */
        $media = Media::query()->whereKey(array_filter(array_column($content['cards'], 'media_id')))->get()->keyBy('id');

        $content['cards'] = array_map(fn (array $card): array => [
            'title' => $card['title'],
            'text' => $card['text'],
            'media' => $card['media_id'] === null ? null : $media->get($card['media_id']),
        ], $content['cards']);

        return $content;
    }

    /**
     * Saves validated content. Returns false when nothing changed.
     *
     * @param  array{heading: string, subheading?: ?string, cards: list<array{media_id?: mixed, title: string, text: string}>}  $content
     */
    public function save(array $content, ?int $userId): bool
    {
        $normalised = $this->normalise($content);
        $stored = Setting::query()->where('key_name', self::SETTING_KEY)->exists();

        if ($stored && $normalised === $this->content()) {
            return false;
        }

        DB::transaction(fn () => Setting::query()->updateOrCreate(['key_name' => self::SETTING_KEY], [
            'value' => json_encode($normalised, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
            'value_type' => 'json',
            'group_name' => 'home',
            'description' => 'Beranda: Keunggulan Layanan (judul, subjudul, card)',
            'is_public' => true,
            'updated_by' => $userId,
        ]));

        Cache::forget(self::CACHE_KEY);

        return true;
    }

    /**
     * Number of cards that use the given media id (for MediaLibrary::usages()).
     */
    public function cardsUsingMedia(int $mediaId): int
    {
        return count(array_filter($this->content()['cards'], fn (array $card): bool => $card['media_id'] === $mediaId));
    }

    /**
     * @param  array<string, mixed>  $content
     * @return array{heading: string, subheading: string, cards: list<array{media_id: ?int, title: string, text: string}>}
     */
    private function normalise(array $content): array
    {
        $cards = [];
        foreach (array_slice(array_values((array) ($content['cards'] ?? [])), 0, self::MAX_CARDS) as $card) {
            if (! is_array($card)) {
                continue;
            }

            $mediaId = $card['media_id'] ?? null;
            $cards[] = [
                'media_id' => is_numeric($mediaId) && (int) $mediaId > 0 ? (int) $mediaId : null,
                'title' => trim((string) ($card['title'] ?? '')),
                'text' => trim((string) ($card['text'] ?? '')),
            ];
        }

        return [
            'heading' => trim((string) ($content['heading'] ?? '')),
            'subheading' => trim((string) ($content['subheading'] ?? '')),
            'cards' => $cards,
        ];
    }
}
