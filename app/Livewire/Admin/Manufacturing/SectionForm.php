<?php

namespace App\Livewire\Admin\Manufacturing;

use App\Enums\PublicationStatus;
use App\Livewire\Concerns\PicksMedia;
use App\Models\ManufacturingSection;
use App\Models\Media;
use App\Services\ActivityLogger;
use App\Support\ContentSlug;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts.admin')]
class SectionForm extends Component
{
    use PicksMedia;

    #[Locked]
    public ?int $sectionId = null;

    #[Locked]
    public string $originalStatus = 'draft';

    public string $title = '';

    public string $slug = '';

    public bool $slugEdited = false;

    public string $description = '';

    public string $status = 'draft';

    public int $sort_order = 0;

    public ?int $featured_media_id = null;

    public function mount(?ManufacturingSection $section = null): void
    {
        if ($section === null || ! $section->exists) {
            $this->authorize('create', ManufacturingSection::class);

            return;
        }

        $this->authorize('update', $section);

        $this->sectionId = $section->id;
        $this->title = $section->title;
        $this->slug = $section->slug;
        $this->slugEdited = true;
        $this->description = (string) $section->description;
        $this->status = $section->status->value;
        $this->originalStatus = $section->status->value;
        $this->sort_order = $section->sort_order;
        $this->featured_media_id = $section->featured_media_id;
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
        return (bool) Auth::user()?->can('publish', ManufacturingSection::class);
    }

    #[Computed]
    public function featuredMedia(): ?Media
    {
        return $this->featured_media_id === null ? null : Media::query()->find($this->featured_media_id);
    }

    public function save(ActivityLogger $activityLogger): void
    {
        $section = $this->sectionId === null ? null : ManufacturingSection::query()->findOrFail($this->sectionId);
        $section === null ? $this->authorize('create', ManufacturingSection::class) : $this->authorize('update', $section);

        $statusChanges = $section === null ? $this->status !== PublicationStatus::Draft->value : $this->status !== $this->originalStatus;
        if ($statusChanges) {
            $this->authorize('publish', ManufacturingSection::class);
        }

        $this->slug = trim($this->slug);
        $validated = $this->validate(
            [
                'title' => ['required', 'string', 'max:191'],
                'slug' => ContentSlug::rules('manufacturing_sections', $this->sectionId),
                'description' => ['nullable', 'string', 'max:2000'],
                'status' => ['required', Rule::enum(PublicationStatus::class)],
                'sort_order' => ['required', 'integer', 'min:0', 'max:65535'],
                'featured_media_id' => ['nullable', 'integer', Rule::exists('media', 'id')],
            ],
            [
                'title.required' => 'Judul section wajib diisi.',
                ...ContentSlug::messages(),
            ],
        );

        $attributes = [
            'title' => $validated['title'],
            'slug' => $validated['slug'],
            'description' => trim((string) $validated['description']) ?: null,
            'status' => PublicationStatus::from($validated['status']),
            'sort_order' => $validated['sort_order'],
            'featured_media_id' => $validated['featured_media_id'],
        ];

        if ($section === null) {
            $section = ManufacturingSection::create($attributes);
            $activityLogger->log('manufacturing_sections.created', $section, ['status' => $section->status->value]);
        } else {
            $section->fill($attributes);
            $changed = array_values(array_diff(array_keys($section->getDirty()), ['updated_at']));
            $section->save();

            if ($changed !== []) {
                $activityLogger->log('manufacturing_sections.updated', $section, ['fields' => $changed]);
            }
            if ($this->originalStatus !== $section->status->value) {
                $activityLogger->log('manufacturing_sections.status_changed', $section, ['from' => $this->originalStatus, 'to' => $section->status->value]);
            }
        }

        session()->flash('status', 'Section disimpan.');
        $this->redirectRoute('admin.manufacturing.index');
    }

    public function render()
    {
        return view('livewire.admin.manufacturing.section-form', [
            'statusOptions' => PublicationStatus::options(),
        ])->title($this->sectionId === null ? 'Tambah Section Manufaktur' : 'Ubah Section Manufaktur');
    }

    /**
     * @return list<string>
     */
    protected function pickableMediaProperties(): array
    {
        return ['featured_media_id'];
    }
}
