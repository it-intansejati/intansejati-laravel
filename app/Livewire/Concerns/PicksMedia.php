<?php

namespace App\Livewire\Concerns;

use App\Models\Media;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;

/**
 * Lets a form pick an existing image from the Media Library into one of its properties.
 * Uploading stays in the Media Library module (single place for upload validation).
 */
trait PicksMedia
{
    public string $mediaSearch = '';

    /** Property name currently being picked, or null when the picker is closed. */
    public ?string $pickingMediaFor = null;

    public function openMediaPicker(string $property): void
    {
        abort_unless(in_array($property, $this->pickableMediaProperties(), true), 403);

        $this->pickingMediaFor = $property;
        $this->mediaSearch = '';
    }

    public function closeMediaPicker(): void
    {
        $this->pickingMediaFor = null;
    }

    public function pickMedia(int $mediaId): void
    {
        $property = $this->pickingMediaFor;
        abort_unless($property !== null && in_array($property, $this->pickableMediaProperties(), true) && property_exists($this, $property), 403);

        $this->{$property} = Media::query()->whereKey($mediaId)->value('id');
        $this->pickingMediaFor = null;
    }

    public function clearMedia(string $property): void
    {
        abort_unless(in_array($property, $this->pickableMediaProperties(), true) && property_exists($this, $property), 403);

        $this->{$property} = null;
    }

    /**
     * @return Collection<int, Media>
     */
    #[Computed]
    public function mediaResults(): Collection
    {
        $search = trim($this->mediaSearch);

        return Media::query()
            ->when($search !== '', function ($query) use ($search): void {
                $term = '%'.addcslashes($search, '%_\\').'%';
                $query->where(fn ($inner) => $inner->where('original_name', 'like', $term)->orWhere('alt_text', 'like', $term));
            })
            ->latest('id')
            ->limit(18)
            ->get();
    }

    /**
     * Properties that may receive a media id.
     *
     * @return list<string>
     */
    abstract protected function pickableMediaProperties(): array;
}
