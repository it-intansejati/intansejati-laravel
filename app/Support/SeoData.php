<?php

namespace App\Support;

/**
 * Everything the public <head> needs for one page.
 */
final readonly class SeoData
{
    public function __construct(
        public string $title,
        public ?string $description,
        public string $canonical,
        public string $robots,
        public string $ogTitle,
        public ?string $ogDescription,
        public ?string $ogImage,
        public string $ogType = 'website',
    ) {}
}
