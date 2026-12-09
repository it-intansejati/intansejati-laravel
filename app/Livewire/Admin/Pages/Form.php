<?php

namespace App\Livewire\Admin\Pages;

use App\Enums\PublicationStatus;
use App\Livewire\Concerns\EditsSeo;
use App\Livewire\Concerns\PicksMedia;
use App\Models\Media;
use App\Models\Page;
use App\Services\ActivityLogger;
use App\Support\ContentSlug;
use App\Support\HtmlSanitizer;
use Illuminate\Support\Carbon;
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
    use EditsSeo, PicksMedia;

    #[Locked]
    public ?int $pageId = null;

    #[Locked]
    public string $originalStatus = 'draft';

    public string $title = '';

    public string $slug = '';

    public bool $slugEdited = false;

    public string $excerpt = '';

    public string $body = '';

    public string $template = 'default';

    public string $status = 'draft';

    /** Local business time (Asia/Jakarta) in Y-m-d\TH:i, converted to UTC on save. */
    public string $published_at = '';

    public ?int $featured_media_id = null;

    public function mount(?Page $page = null): void
    {
        if ($page === null || ! $page->exists) {
            $this->authorize('create', Page::class);

            return;
        }

        $this->authorize('update', $page);

        $this->pageId = $page->id;
        $this->title = $page->title;
        $this->slug = $page->slug;
        $this->slugEdited = true;
        $this->excerpt = (string) $page->excerpt;
        $this->body = (string) $page->body;
        $this->template = $page->template;
        $this->status = $page->status->value;
        $this->originalStatus = $page->status->value;
        $this->published_at = $page->published_at?->timezone(config('app.business_timezone'))->format('Y-m-d\TH:i') ?? '';
        $this->featured_media_id = $page->featured_media_id;

        $this->loadSeo($page);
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
        return (bool) Auth::user()?->can('publish', Page::class);
    }

    #[Computed]
    public function featuredMedia(): ?Media
    {
        return $this->featured_media_id === null ? null : Media::query()->find($this->featured_media_id);
    }

    public function save(ActivityLogger $activityLogger): void
    {
        $page = $this->pageId === null ? null : Page::query()->findOrFail($this->pageId);
        $page === null ? $this->authorize('create', Page::class) : $this->authorize('update', $page);

        $statusChanges = $page === null ? $this->status !== PublicationStatus::Draft->value : $this->status !== $this->originalStatus;
        if ($statusChanges) {
            $this->authorize('publish', Page::class);
        }

        $this->slug = trim($this->slug);
        $validated = $this->validate(
            [
                'title' => ['required', 'string', 'max:191'],
                'slug' => ContentSlug::rules('pages', $this->pageId, topLevel: true),
                'excerpt' => ['nullable', 'string', 'max:500'],
                'body' => ['nullable', 'string', 'max:500000'],
                'template' => ['required', Rule::in(array_keys(Page::TEMPLATES))],
                'status' => ['required', Rule::enum(PublicationStatus::class)],
                'published_at' => ['nullable', 'date_format:Y-m-d\TH:i'],
                'featured_media_id' => ['nullable', 'integer', Rule::exists('media', 'id')],
                ...$this->seoRules(),
            ],
            [
                'title.required' => 'Judul wajib diisi.',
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
            'excerpt' => trim((string) $validated['excerpt']) ?: null,
            'body' => HtmlSanitizer::clean($validated['body']),
            'template' => $validated['template'],
            'status' => $status,
            'published_at' => $publishedAt,
            'featured_media_id' => $validated['featured_media_id'],
            'updated_by' => Auth::id(),
        ];

        DB::transaction(function () use ($page, $attributes, $activityLogger): void {
            if ($page === null) {
                $page = Page::create([...$attributes, 'created_by' => Auth::id()]);
                $activityLogger->log('pages.created', $page, ['status' => $page->status->value]);
            } else {
                $page->fill($attributes);
                $changed = array_values(array_diff(array_keys($page->getDirty()), ['updated_by', 'updated_at']));
                $page->save();

                if ($changed !== []) {
                    $activityLogger->log('pages.updated', $page, ['fields' => $changed]);
                }
                if ($this->originalStatus !== $page->status->value) {
                    $activityLogger->log('pages.status_changed', $page, ['from' => $this->originalStatus, 'to' => $page->status->value]);
                }
            }

            $this->saveSeo($page, $activityLogger);
        });

        session()->flash('status', 'Halaman disimpan.');
        $this->redirectRoute('admin.pages.index');
    }

    public function render()
    {
        return view('livewire.admin.pages.form', [
            'statusOptions' => PublicationStatus::options(),
            'templates' => Page::TEMPLATES,
        ])->title($this->pageId === null ? 'Tambah Halaman' : 'Ubah Halaman');
    }

    /**
     * @return list<string>
     */
    protected function pickableMediaProperties(): array
    {
        return $this->seoEditable() ? ['featured_media_id', 'seo_og_image_id'] : ['featured_media_id'];
    }
}
