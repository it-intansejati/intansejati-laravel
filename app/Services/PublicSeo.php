<?php

namespace App\Services;

use App\Models\Media;
use App\Models\SeoMetadata;
use App\Support\SeoData;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Builds <head> data for public pages: the content's own seo_metadata first, then content fallbacks,
 * then site defaults. While indexing is not allowed (D95) every page is noindex.
 */
class PublicSeo
{
    public const FALLBACK_SITE_NAME = 'PT Intan Sejati';

    public function __construct(private readonly SiteSettings $settings) {}

    public function siteName(): string
    {
        return (string) ($this->settings->get('site_name') ?: self::FALLBACK_SITE_NAME);
    }

    public function indexingAllowed(): bool
    {
        return (bool) $this->settings->get('seo_allow_indexing');
    }

    public function build(
        string $title,
        ?string $description = null,
        ?Model $model = null,
        ?Media $image = null,
        string $ogType = 'website',
        ?string $canonical = null,
    ): SeoData {
        $seo = $model?->relationLoaded('seo') ? $model->getRelation('seo') : $this->seoFor($model);

        $metaTitle = $seo?->meta_title ?: $title;
        $fullTitle = $metaTitle === $this->siteName() ? $metaTitle : $metaTitle.' · '.$this->siteName();
        $metaDescription = $seo?->meta_description
            ?: ($description !== null && trim(strip_tags($description)) !== '' ? Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags($description))), 160) : null)
            ?: $this->settings->get('seo_default_description');

        $ogImage = $seo?->ogImage ?? $image;
        $robots = $this->indexingAllowed() ? ($seo?->robots ? str_replace(',', ', ', $seo->robots) : 'index, follow') : 'noindex, nofollow';

        return new SeoData(
            title: $fullTitle,
            description: $metaDescription,
            canonical: $seo?->canonical_url ?: ($canonical ?? url()->current()),
            robots: $robots,
            ogTitle: $seo?->og_title ?: $metaTitle,
            ogDescription: $seo?->og_description ?: $metaDescription,
            ogImage: $ogImage instanceof Media ? url($ogImage->publicUrl()) : null,
            ogType: $ogType,
        );
    }

    private function seoFor(?Model $model): ?SeoMetadata
    {
        if ($model === null) {
            return null;
        }

        return SeoMetadata::query()->with('ogImage')
            ->where('seoable_type', $model->getMorphClass())
            ->where('seoable_id', $model->getKey())
            ->first();
    }
}
