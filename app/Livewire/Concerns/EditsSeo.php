<?php

namespace App\Livewire\Concerns;

use App\Models\Media;
use App\Models\SeoMetadata;
use App\Services\ActivityLogger;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;

/**
 * Basic SEO fields embedded in content forms (seo_metadata, morph target page/product/article/gallery).
 * Fields are editable only with seo.update; otherwise they are shown read-only and never saved.
 */
trait EditsSeo
{
    public const ROBOTS_OPTIONS = [
        '' => 'Default (index, follow)',
        'index,follow' => 'index, follow',
        'noindex,follow' => 'noindex, follow',
        'noindex,nofollow' => 'noindex, nofollow',
    ];

    public string $seo_meta_title = '';

    public string $seo_meta_description = '';

    public string $seo_canonical_url = '';

    public string $seo_robots = '';

    public string $seo_og_title = '';

    public string $seo_og_description = '';

    public ?int $seo_og_image_id = null;

    #[Computed]
    public function canEditSeo(): bool
    {
        return $this->seoEditable();
    }

    #[Computed]
    public function ogImage(): ?Media
    {
        return $this->seo_og_image_id === null ? null : Media::query()->find($this->seo_og_image_id);
    }

    protected function seoEditable(): bool
    {
        return (bool) Auth::user()?->hasPermission('seo.update');
    }

    protected function loadSeo(Model $model): void
    {
        $seo = SeoMetadata::query()
            ->where('seoable_type', $model->getMorphClass())
            ->where('seoable_id', $model->getKey())
            ->first();

        if ($seo === null) {
            return;
        }

        $this->seo_meta_title = (string) $seo->meta_title;
        $this->seo_meta_description = (string) $seo->meta_description;
        $this->seo_canonical_url = (string) $seo->canonical_url;
        $this->seo_robots = (string) $seo->robots;
        $this->seo_og_title = (string) $seo->og_title;
        $this->seo_og_description = (string) $seo->og_description;
        $this->seo_og_image_id = $seo->og_image_id;
    }

    /**
     * @return array<string, list<mixed>>
     */
    protected function seoRules(): array
    {
        if (! $this->seoEditable()) {
            return [];
        }

        return [
            'seo_meta_title' => ['nullable', 'string', 'max:191'],
            'seo_meta_description' => ['nullable', 'string', 'max:500'],
            'seo_canonical_url' => ['nullable', 'url:http,https', 'max:2048'],
            'seo_robots' => ['nullable', Rule::in(array_keys(self::ROBOTS_OPTIONS))],
            'seo_og_title' => ['nullable', 'string', 'max:191'],
            'seo_og_description' => ['nullable', 'string', 'max:500'],
            'seo_og_image_id' => ['nullable', 'integer', Rule::exists('media', 'id')],
        ];
    }

    protected function saveSeo(Model $model, ActivityLogger $activityLogger): void
    {
        if (! $this->seoEditable()) {
            return;
        }

        $values = [
            'meta_title' => trim($this->seo_meta_title) ?: null,
            'meta_description' => trim($this->seo_meta_description) ?: null,
            'canonical_url' => trim($this->seo_canonical_url) ?: null,
            'robots' => $this->seo_robots ?: null,
            'og_title' => trim($this->seo_og_title) ?: null,
            'og_description' => trim($this->seo_og_description) ?: null,
            'og_image_id' => $this->seo_og_image_id,
        ];

        $seo = SeoMetadata::query()->firstOrNew([
            'seoable_type' => $model->getMorphClass(),
            'seoable_id' => $model->getKey(),
        ]);

        if (! $seo->exists && array_filter($values) === []) {
            return;
        }

        $seo->fill($values);
        if ($seo->isDirty()) {
            $changed = array_keys($seo->getDirty());
            $seo->save();
            $activityLogger->log('seo.updated', $model, ['fields' => array_values(array_diff($changed, ['seoable_type', 'seoable_id']))]);
        }
    }
}
