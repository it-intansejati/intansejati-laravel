<?php

namespace App\Livewire\Admin\Galleries;

use App\Enums\PublicationStatus;
use App\Livewire\Concerns\EditsSeo;
use App\Livewire\Concerns\PicksMedia;
use App\Models\Gallery;
use App\Models\Media;
use App\Services\ActivityLogger;
use App\Support\ContentSlug;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts.admin')]
class Form extends Component
{
    use EditsSeo;
    use PicksMedia {
        pickMedia as assignPickedMedia;
    }

    public const MAX_ITEMS = 100;

    /** Pseudo-property used by the media picker to append an image to the gallery. */
    private const ITEM_PICKER = 'gallery';

    #[Locked]
    public ?int $galleryId = null;

    #[Locked]
    public string $originalStatus = 'draft';

    public string $title = '';

    public string $slug = '';

    public bool $slugEdited = false;

    public string $description = '';

    public string $status = 'draft';

    /** Local business time (Asia/Jakarta) in Y-m-d\TH:i, converted to UTC on save. */
    public string $published_at = '';

    public int $sort_order = 0;

    public ?int $cover_media_id = null;

    /** @var list<array{media_id: int, caption: string, alt_text: string}> */
    public array $items = [];

    public function mount(?Gallery $gallery = null): void
    {
        if ($gallery === null || ! $gallery->exists) {
            $this->authorize('create', Gallery::class);

            return;
        }

        $this->authorize('update', $gallery);

        $this->galleryId = $gallery->id;
        $this->title = $gallery->title;
        $this->slug = $gallery->slug;
        $this->slugEdited = true;
        $this->description = (string) $gallery->description;
        $this->status = $gallery->status->value;
        $this->originalStatus = $gallery->status->value;
        $this->published_at = $gallery->published_at?->timezone(config('app.business_timezone'))->format('Y-m-d\TH:i') ?? '';
        $this->sort_order = $gallery->sort_order;
        $this->cover_media_id = $gallery->cover_media_id;
        $this->items = $this->itemRowsOf($gallery);

        $this->loadSeo($gallery);
    }

    public function updatedTitle(string $value): void
    {
        if (! $this->slugEdited) {
            $this->slug = ContentSlug::make($value);
        }
    }

    public function updatedSlug(): void
    {
        $this->slugEdited = true;
    }

    #[Computed]
    public function canPublish(): bool
    {
        return (bool) Auth::user()?->can('publish', Gallery::class);
    }

    #[Computed]
    public function coverMedia(): ?Media
    {
        return $this->cover_media_id === null ? null : Media::query()->find($this->cover_media_id);
    }

    /**
     * @return Collection<int, Media>
     */
    #[Computed]
    public function itemMedia(): Collection
    {
        return Media::query()->whereKey(array_column($this->items, 'media_id'))->get()->keyBy('id');
    }

    public function pickMedia(int $mediaId): void
    {
        if ($this->pickingMediaFor !== self::ITEM_PICKER) {
            $this->assignPickedMedia($mediaId);

            return;
        }

        $this->pickingMediaFor = null;
        $mediaId = Media::query()->whereKey($mediaId)->value('id');

        if ($mediaId === null || in_array($mediaId, array_column($this->items, 'media_id'), true)) {
            return;
        }
        if (count($this->items) >= self::MAX_ITEMS) {
            $this->addError('items', 'Maksimal '.self::MAX_ITEMS.' gambar per galeri.');

            return;
        }

        $this->items[] = ['media_id' => $mediaId, 'caption' => '', 'alt_text' => ''];
        unset($this->itemMedia);
    }

    public function moveItem(int $index, string $direction): void
    {
        $rows = array_values($this->items);
        $target = $direction === 'up' ? $index - 1 : $index + 1;

        if (isset($rows[$index], $rows[$target])) {
            [$rows[$index], $rows[$target]] = [$rows[$target], $rows[$index]];
        }

        $this->items = $rows;
    }

    public function removeItem(int $index): void
    {
        unset($this->items[$index]);
        $this->items = array_values($this->items);
        unset($this->itemMedia);
    }

    public function save(ActivityLogger $activityLogger): void
    {
        $gallery = $this->galleryId === null ? null : Gallery::query()->findOrFail($this->galleryId);
        $gallery === null ? $this->authorize('create', Gallery::class) : $this->authorize('update', $gallery);

        $statusChanges = $gallery === null ? $this->status !== PublicationStatus::Draft->value : $this->status !== $this->originalStatus;
        if ($statusChanges) {
            $this->authorize('publish', Gallery::class);
        }

        $this->slug = trim($this->slug);
        $this->items = array_values($this->items);

        $validated = $this->validate(
            [
                'title' => ['required', 'string', 'max:191'],
                'slug' => ContentSlug::rules('galleries', $this->galleryId),
                'description' => ['nullable', 'string', 'max:2000'],
                'status' => ['required', Rule::enum(PublicationStatus::class)],
                'published_at' => ['nullable', 'date_format:Y-m-d\TH:i'],
                'sort_order' => ['required', 'integer', 'min:0', 'max:65535'],
                'cover_media_id' => ['nullable', 'integer', Rule::exists('media', 'id')],
                'items' => ['array', 'max:'.self::MAX_ITEMS],
                'items.*.media_id' => ['required', 'integer', 'distinct', Rule::exists('media', 'id')],
                'items.*.caption' => ['nullable', 'string', 'max:500'],
                'items.*.alt_text' => ['nullable', 'string', 'max:255'],
                ...$this->seoRules(),
            ],
            [
                'title.required' => 'Judul galeri wajib diisi.',
                'items.*.media_id.exists' => 'Gambar tidak lagi tersedia di Media Library.',
                'items.*.media_id.distinct' => 'Gambar yang sama tidak boleh dipakai dua kali.',
                ...ContentSlug::messages(),
            ],
        );

        $status = PublicationStatus::from($validated['status']);
        $publishedAt = $validated['published_at']
            ? Carbon::createFromFormat('Y-m-d\TH:i', $validated['published_at'], config('app.business_timezone'))->utc()
            : null;
        if ($status === PublicationStatus::Published && $publishedAt === null) {
            $publishedAt = now();
        }

        $attributes = [
            'title' => $validated['title'],
            'slug' => $validated['slug'],
            'description' => trim((string) $validated['description']) ?: null,
            'status' => $status,
            'published_at' => $publishedAt,
            'sort_order' => $validated['sort_order'],
            'cover_media_id' => $validated['cover_media_id'],
        ];

        $items = array_map(fn (array $row): array => [
            'media_id' => (int) $row['media_id'],
            'caption' => trim((string) ($row['caption'] ?? '')),
            'alt_text' => trim((string) ($row['alt_text'] ?? '')),
        ], $validated['items']);

        DB::transaction(function () use ($gallery, $attributes, $items, $activityLogger): void {
            if ($gallery === null) {
                $gallery = Gallery::create($attributes);
                $this->syncItems($gallery, $items);
                $activityLogger->log('galleries.created', $gallery, ['status' => $gallery->status->value, 'items' => count($items)]);
            } else {
                $gallery->fill($attributes);
                $changed = array_values(array_diff(array_keys($gallery->getDirty()), ['updated_at']));
                $gallery->save();

                if ($this->syncItems($gallery, $items)) {
                    $changed[] = 'items';
                }
                if ($changed !== []) {
                    $activityLogger->log('galleries.updated', $gallery, ['fields' => $changed]);
                }
                if ($this->originalStatus !== $gallery->status->value) {
                    $activityLogger->log('galleries.status_changed', $gallery, ['from' => $this->originalStatus, 'to' => $gallery->status->value]);
                }
            }

            $this->saveSeo($gallery, $activityLogger);
        });

        session()->flash('status', 'Galeri disimpan.');
        $this->redirectRoute('admin.galleries.index');
    }

    public function render()
    {
        return view('livewire.admin.galleries.form', [
            'statusOptions' => PublicationStatus::options(),
        ])->title($this->galleryId === null ? 'Tambah Galeri' : 'Ubah Galeri');
    }

    /**
     * @return list<string>
     */
    protected function pickableMediaProperties(): array
    {
        $properties = ['cover_media_id', self::ITEM_PICKER];

        return $this->seoEditable() ? [...$properties, 'seo_og_image_id'] : $properties;
    }

    /**
     * Rows are matched on media_id (unique per gallery), so ids sent by the browser are never trusted.
     *
     * @param  list<array{media_id: int, caption: string, alt_text: string}>  $items
     */
    private function syncItems(Gallery $gallery, array $items): bool
    {
        if ($this->itemRowsOf($gallery) === $items) {
            return false;
        }

        $gallery->items()->whereNotIn('media_id', array_column($items, 'media_id'))->delete();
        foreach ($items as $position => $item) {
            $gallery->items()->updateOrCreate(['media_id' => $item['media_id']], [
                'caption' => $item['caption'] !== '' ? $item['caption'] : null,
                'alt_text' => $item['alt_text'] !== '' ? $item['alt_text'] : null,
                'sort_order' => $position,
            ]);
        }

        return true;
    }

    /**
     * @return list<array{media_id: int, caption: string, alt_text: string}>
     */
    private function itemRowsOf(Gallery $gallery): array
    {
        return $gallery->items()->orderBy('id')->get()
            ->map(fn ($item): array => [
                'media_id' => (int) $item->media_id,
                'caption' => (string) $item->caption,
                'alt_text' => (string) $item->alt_text,
            ])
            ->values()
            ->all();
    }
}
