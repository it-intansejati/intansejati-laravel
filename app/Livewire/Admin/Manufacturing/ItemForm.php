<?php

namespace App\Livewire\Admin\Manufacturing;

use App\Enums\PublicationStatus;
use App\Livewire\Concerns\PicksMedia;
use App\Models\ManufacturingItem;
use App\Models\ManufacturingSection;
use App\Models\Media;
use App\Services\ActivityLogger;
use App\Support\ContentSlug;
use App\Support\HtmlSanitizer;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts.admin')]
class ItemForm extends Component
{
    use PicksMedia {
        pickMedia as assignPickedMedia;
    }

    public const MAX_MEDIA = 30;

    /** Pseudo-property used by the media picker to append an image to the item. */
    private const MEDIA_PICKER = 'gallery';

    #[Locked]
    public ?int $itemId = null;

    #[Locked]
    public string $originalStatus = 'draft';

    public ?int $section_id = null;

    public string $title = '';

    public string $slug = '';

    public bool $slugEdited = false;

    public string $description = '';

    public string $status = 'draft';

    public int $sort_order = 0;

    /** @var list<array{media_id: int, caption: string}> */
    public array $mediaRows = [];

    public function mount(?ManufacturingSection $section = null, ?ManufacturingItem $item = null): void
    {
        if ($item === null || ! $item->exists) {
            $this->authorize('create', ManufacturingItem::class);
            abort_if($section === null || ! $section->exists, 404);

            $this->section_id = $section->id;
            $this->sort_order = (int) $section->items()->max('sort_order') + 1;

            return;
        }

        $this->authorize('update', $item);
        abort_if($item->section()->doesntExist(), 404);

        $this->itemId = $item->id;
        $this->section_id = $item->section_id;
        $this->title = $item->title;
        $this->slug = $item->slug;
        $this->slugEdited = true;
        $this->description = (string) $item->description;
        $this->status = $item->status->value;
        $this->originalStatus = $item->status->value;
        $this->sort_order = $item->sort_order;
        $this->mediaRows = $this->mediaRowsOf($item);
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
        return (bool) Auth::user()?->can('publish', ManufacturingItem::class);
    }

    /**
     * @return Collection<int, ManufacturingSection>
     */
    #[Computed]
    public function sectionOptions(): Collection
    {
        return ManufacturingSection::query()->orderBy('sort_order')->orderBy('title')->get(['id', 'title']);
    }

    /**
     * @return Collection<int, Media>
     */
    #[Computed]
    public function selectedMedia(): Collection
    {
        return Media::query()->whereKey(array_column($this->mediaRows, 'media_id'))->get()->keyBy('id');
    }

    public function pickMedia(int $mediaId): void
    {
        if ($this->pickingMediaFor !== self::MEDIA_PICKER) {
            $this->assignPickedMedia($mediaId);

            return;
        }

        $this->pickingMediaFor = null;
        $mediaId = Media::query()->whereKey($mediaId)->value('id');

        if ($mediaId === null || in_array($mediaId, array_column($this->mediaRows, 'media_id'), true)) {
            return;
        }
        if (count($this->mediaRows) >= self::MAX_MEDIA) {
            $this->addError('mediaRows', 'Maksimal '.self::MAX_MEDIA.' gambar per item.');

            return;
        }

        $this->mediaRows[] = ['media_id' => $mediaId, 'caption' => ''];
        unset($this->selectedMedia);
    }

    public function moveMedia(int $index, string $direction): void
    {
        $rows = array_values($this->mediaRows);
        $target = $direction === 'up' ? $index - 1 : $index + 1;

        if (isset($rows[$index], $rows[$target])) {
            [$rows[$index], $rows[$target]] = [$rows[$target], $rows[$index]];
        }

        $this->mediaRows = $rows;
    }

    public function removeMedia(int $index): void
    {
        unset($this->mediaRows[$index]);
        $this->mediaRows = array_values($this->mediaRows);
        unset($this->selectedMedia);
    }

    public function save(ActivityLogger $activityLogger): void
    {
        $item = $this->itemId === null ? null : ManufacturingItem::query()->findOrFail($this->itemId);
        $item === null ? $this->authorize('create', ManufacturingItem::class) : $this->authorize('update', $item);

        $statusChanges = $item === null ? $this->status !== PublicationStatus::Draft->value : $this->status !== $this->originalStatus;
        if ($statusChanges) {
            $this->authorize('publish', ManufacturingItem::class);
        }

        $this->slug = trim($this->slug);
        $this->mediaRows = array_values($this->mediaRows);

        $validated = $this->validate(
            [
                'section_id' => ['required', 'integer', Rule::exists('manufacturing_sections', 'id')->whereNull('deleted_at')],
                'title' => ['required', 'string', 'max:191'],
                'slug' => ContentSlug::rules('manufacturing_items', $this->itemId),
                'description' => ['nullable', 'string', 'max:20000'],
                'status' => ['required', Rule::enum(PublicationStatus::class)],
                'sort_order' => ['required', 'integer', 'min:0', 'max:65535'],
                'mediaRows' => ['array', 'max:'.self::MAX_MEDIA],
                'mediaRows.*.media_id' => ['required', 'integer', 'distinct', Rule::exists('media', 'id')],
                'mediaRows.*.caption' => ['nullable', 'string', 'max:500'],
            ],
            [
                'section_id.required' => 'Pilih section.',
                'section_id.exists' => 'Section tidak tersedia atau sudah dihapus.',
                'title.required' => 'Judul item wajib diisi.',
                'mediaRows.*.media_id.exists' => 'Gambar tidak lagi tersedia di Media Library.',
                'mediaRows.*.media_id.distinct' => 'Gambar yang sama tidak boleh dipakai dua kali.',
                ...ContentSlug::messages(),
            ],
        );

        $attributes = [
            'section_id' => (int) $validated['section_id'],
            'title' => $validated['title'],
            'slug' => $validated['slug'],
            'description' => HtmlSanitizer::clean($validated['description']),
            'status' => PublicationStatus::from($validated['status']),
            'sort_order' => $validated['sort_order'],
        ];

        $mediaRows = array_map(fn (array $row): array => [
            'media_id' => (int) $row['media_id'],
            'caption' => trim((string) ($row['caption'] ?? '')),
        ], $validated['mediaRows']);

        DB::transaction(function () use ($item, $attributes, $mediaRows, $activityLogger): void {
            if ($item === null) {
                $item = ManufacturingItem::create($attributes);
                $this->syncMedia($item, $mediaRows);
                $activityLogger->log('manufacturing_items.created', $item, ['status' => $item->status->value, 'media' => count($mediaRows)]);

                return;
            }

            $item->fill($attributes);
            $changed = array_values(array_diff(array_keys($item->getDirty()), ['updated_at']));
            $item->save();

            if ($this->syncMedia($item, $mediaRows)) {
                $changed[] = 'media';
            }
            if ($changed !== []) {
                $activityLogger->log('manufacturing_items.updated', $item, ['fields' => $changed]);
            }
            if ($this->originalStatus !== $item->status->value) {
                $activityLogger->log('manufacturing_items.status_changed', $item, ['from' => $this->originalStatus, 'to' => $item->status->value]);
            }
        });

        session()->flash('status', 'Item disimpan.');
        $this->redirectRoute('admin.manufacturing.items', ['section' => $attributes['section_id']]);
    }

    public function render()
    {
        return view('livewire.admin.manufacturing.item-form', [
            'statusOptions' => PublicationStatus::options(),
        ])->title($this->itemId === null ? 'Tambah Item Manufaktur' : 'Ubah Item Manufaktur');
    }

    /**
     * @return list<string>
     */
    protected function pickableMediaProperties(): array
    {
        return [self::MEDIA_PICKER];
    }

    /**
     * @param  list<array{media_id: int, caption: string}>  $rows
     */
    private function syncMedia(ManufacturingItem $item, array $rows): bool
    {
        if ($this->mediaRowsOf($item) === $rows) {
            return false;
        }

        $pivot = [];
        foreach ($rows as $position => $row) {
            $pivot[$row['media_id']] = ['caption' => $row['caption'] !== '' ? $row['caption'] : null, 'sort_order' => $position];
        }
        $item->media()->sync($pivot);

        return true;
    }

    /**
     * @return list<array{media_id: int, caption: string}>
     */
    private function mediaRowsOf(ManufacturingItem $item): array
    {
        return $item->media()->get()
            ->map(fn (Media $media): array => ['media_id' => (int) $media->id, 'caption' => (string) $media->pivot->caption])
            ->values()
            ->all();
    }
}
