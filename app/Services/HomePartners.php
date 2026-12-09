<?php

namespace App\Services;

use App\Models\Media;
use App\Models\Setting;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Home page section "Partner Kami" (D127): heading, subheading and an ordered list of partner logos.
 *
 * Stored as one JSON row in the existing `settings` table (no new table), like HomeAdvantages (D126).
 * Logos reference Media ids; MediaLibrary::usages() reads them so a logo in use cannot be deleted.
 * No partner names or logos are pre-filled: the section stays hidden until the owner adds logos.
 */
class HomePartners
{
    public const SETTING_KEY = 'home_partners';

    public const MAX_LOGOS = 40;

    private const CACHE_KEY = 'home_partners.content';

    /**
     * @var array{heading: string, subheading: string, logos: list<array{media_id: ?int, name: string}>}
     */
    private const DEFAULTS = [
        'heading' => 'Partner Kami',
        'subheading' => '',
        'logos' => [],
    ];

    /**
     * @return array{heading: string, subheading: string, logos: list<array{media_id: ?int, name: string}>}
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
     * Content for the public page. Logos whose image no longer exists are left out.
     *
     * @return array{heading: string, subheading: string, logos: list<array{name: string, media: Media}>}
     */
    public function forDisplay(): array
    {
        $content = $this->content();
        /** @var Collection<int, Media> $media */
        $media = Media::query()->whereKey(array_filter(array_column($content['logos'], 'media_id')))->get()->keyBy('id');

        $logos = [];
        foreach ($content['logos'] as $logo) {
            $item = $logo['media_id'] === null ? null : $media->get($logo['media_id']);
            if ($item !== null) {
                $logos[] = ['name' => $logo['name'], 'media' => $item];
            }
        }

        return [
            'heading' => $content['heading'],
            'subheading' => $content['subheading'],
            'logos' => $logos,
        ];
    }

    /**
     * Saves validated content. Returns false when nothing changed.
     *
     * @param  array{heading: string, subheading?: ?string, logos: list<array{media_id?: mixed, name?: ?string}>}  $content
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
            'description' => 'Beranda: Partner Kami (judul, subjudul, logo)',
            'is_public' => true,
            'updated_by' => $userId,
        ]));

        Cache::forget(self::CACHE_KEY);

        return true;
    }

    /**
     * Number of partner logos that use the given media id (for MediaLibrary::usages()).
     */
    public function logosUsingMedia(int $mediaId): int
    {
        return count(array_filter($this->content()['logos'], fn (array $logo): bool => $logo['media_id'] === $mediaId));
    }

    /**
     * @param  array<string, mixed>  $content
     * @return array{heading: string, subheading: string, logos: list<array{media_id: ?int, name: string}>}
     */
    private function normalise(array $content): array
    {
        $logos = [];
        foreach (array_slice(array_values((array) ($content['logos'] ?? [])), 0, self::MAX_LOGOS) as $logo) {
            if (! is_array($logo)) {
                continue;
            }

            $mediaId = $logo['media_id'] ?? null;
            $logos[] = [
                'media_id' => is_numeric($mediaId) && (int) $mediaId > 0 ? (int) $mediaId : null,
                'name' => trim((string) ($logo['name'] ?? '')),
            ];
        }

        return [
            'heading' => trim((string) ($content['heading'] ?? '')),
            'subheading' => trim((string) ($content['subheading'] ?? '')),
            'logos' => $logos,
        ];
    }
}
