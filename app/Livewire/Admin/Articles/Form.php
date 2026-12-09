<?php

namespace App\Livewire\Admin\Articles;

use App\Enums\PublicationStatus;
use App\Livewire\Concerns\EditsSeo;
use App\Livewire\Concerns\PicksMedia;
use App\Models\Article;
use App\Models\ArticleCategory;
use App\Models\ArticleTag;
use App\Models\Media;
use App\Services\ActivityLogger;
use App\Support\ContentSlug;
use App\Support\HtmlSanitizer;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts.admin')]
class Form extends Component
{
    use EditsSeo, PicksMedia;

    #[Locked]
    public ?int $articleId = null;

    #[Locked]
    public string $originalStatus = 'draft';

    /** The category stored on the article; it stays selectable even when it has been made inactive. */
    #[Locked]
    public ?int $originalCategoryId = null;

    public string $title = '';

    public string $slug = '';

    public bool $slugEdited = false;

    public ?int $article_category_id = null;

    /** @var list<int> */
    public array $tagIds = [];

    public string $newTag = '';

    public string $excerpt = '';

    public string $body = '';

    public string $status = 'draft';

    /** Local business time (Asia/Jakarta) in Y-m-d\TH:i, converted to UTC on save. */
    public string $published_at = '';

    public ?int $featured_media_id = null;

    public function mount(?Article $article = null): void
    {
        if ($article === null || ! $article->exists) {
            $this->authorize('create', Article::class);

            return;
        }

        $this->authorize('update', $article);

        $this->articleId = $article->id;
        $this->title = $article->title;
        $this->slug = $article->slug;
        $this->slugEdited = true;
        $this->article_category_id = $article->article_category_id;
        $this->originalCategoryId = $article->article_category_id;
        $this->tagIds = $article->tags()->pluck('article_tags.id')->map(fn ($id): int => (int) $id)->all();
        $this->excerpt = (string) $article->excerpt;
        $this->body = (string) $article->body;
        $this->status = $article->status->value;
        $this->originalStatus = $article->status->value;
        $this->published_at = $article->published_at?->timezone(config('app.business_timezone'))->format('Y-m-d\TH:i') ?? '';
        $this->featured_media_id = $article->featured_media_id;

        $this->loadSeo($article);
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
        return (bool) Auth::user()?->can('publish', Article::class);
    }

    #[Computed]
    public function canCreateTags(): bool
    {
        return (bool) Auth::user()?->can('create', ArticleTag::class);
    }

    /**
     * Active categories, plus the article's current category when it has been made inactive.
     *
     * @return Collection<int, ArticleCategory>
     */
    #[Computed]
    public function categoryOptions(): Collection
    {
        return ArticleCategory::query()
            ->where(fn ($query) => $query->where('status', ArticleCategory::STATUS_ACTIVE)->orWhereKey($this->originalCategoryId ?? 0))
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'name', 'status']);
    }

    /**
     * @return Collection<int, ArticleTag>
     */
    #[Computed]
    public function tagOptions(): Collection
    {
        return ArticleTag::query()->orderBy('name')->get(['id', 'name']);
    }

    #[Computed]
    public function featuredMedia(): ?Media
    {
        return $this->featured_media_id === null ? null : Media::query()->find($this->featured_media_id);
    }

    #[Computed]
    public function authorName(): ?string
    {
        return $this->articleId === null
            ? Auth::user()?->name
            : Article::query()->find($this->articleId)?->author?->name;
    }

    /**
     * Creates a tag from the inline field (or selects the existing tag with the same slug) and ticks it.
     */
    public function addTag(ActivityLogger $activityLogger): void
    {
        $this->authorize('create', ArticleTag::class);

        $name = trim($this->newTag);
        $slug = ContentSlug::make($name);
        if ($name === '' || $slug === '' || mb_strlen($name) > 191) {
            throw ValidationException::withMessages(['newTag' => 'Nama tag wajib diisi (maksimal 191 karakter, mengandung huruf atau angka).']);
        }

        $existing = ArticleTag::withTrashed()->where('slug', $slug)->first();
        if ($existing?->trashed()) {
            throw ValidationException::withMessages(['newTag' => "Tag \"{$existing->name}\" pernah dihapus. Pulihkan di halaman Tag."]);
        }

        if ($existing === null) {
            $existing = ArticleTag::create(['name' => $name, 'slug' => $slug]);
            $activityLogger->log('article_tags.created', $existing);
        }

        if (! in_array($existing->id, array_map('intval', $this->tagIds), true)) {
            $this->tagIds[] = $existing->id;
        }
        $this->newTag = '';
        unset($this->tagOptions);
    }

    public function save(ActivityLogger $activityLogger): void
    {
        $article = $this->articleId === null ? null : Article::query()->findOrFail($this->articleId);
        $article === null ? $this->authorize('create', Article::class) : $this->authorize('update', $article);

        $statusChanges = $article === null ? $this->status !== PublicationStatus::Draft->value : $this->status !== $this->originalStatus;
        if ($statusChanges) {
            $this->authorize('publish', Article::class);
        }

        $this->slug = trim($this->slug);
        $validated = $this->validate(
            [
                'title' => ['required', 'string', 'max:191'],
                'slug' => ContentSlug::rules('articles', $this->articleId),
                'article_category_id' => [
                    'required',
                    'integer',
                    Rule::exists('article_categories', 'id')->whereNull('deleted_at')->where(
                        fn ($query) => $query->where('status', ArticleCategory::STATUS_ACTIVE)->orWhere('id', $this->originalCategoryId ?? 0)
                    ),
                ],
                'tagIds' => ['array', 'max:30'],
                'tagIds.*' => ['integer', 'distinct', Rule::exists('article_tags', 'id')->whereNull('deleted_at')],
                'excerpt' => ['nullable', 'string', 'max:500'],
                'body' => ['required', 'string', 'max:500000'],
                'status' => ['required', Rule::enum(PublicationStatus::class)],
                'published_at' => ['nullable', 'date_format:Y-m-d\TH:i'],
                'featured_media_id' => ['nullable', 'integer', Rule::exists('media', 'id')],
                ...$this->seoRules(),
            ],
            [
                'title.required' => 'Judul wajib diisi.',
                'article_category_id.required' => 'Pilih kategori artikel.',
                'article_category_id.exists' => 'Kategori harus aktif dan belum dihapus.',
                'tagIds.*.exists' => 'Tag yang dipilih tidak tersedia.',
                'tagIds.max' => 'Maksimal 30 tag per artikel.',
                'body.required' => 'Isi artikel wajib diisi.',
                ...ContentSlug::messages(),
            ],
        );

        $body = HtmlSanitizer::clean($validated['body']);
        if ($body === null || trim(strip_tags($body)) === '') {
            throw ValidationException::withMessages(['body' => 'Isi artikel kosong setelah tag yang tidak diizinkan dibuang.']);
        }

        $status = PublicationStatus::from($validated['status']);
        $publishedAt = $validated['published_at']
            ? Carbon::createFromFormat('Y-m-d\TH:i', $validated['published_at'], config('app.business_timezone'))->utc()
            : null;
        if ($status === PublicationStatus::Published && $publishedAt === null) {
            $publishedAt = now();
        }

        $attributes = [
            'article_category_id' => (int) $validated['article_category_id'],
            'title' => $validated['title'],
            'slug' => $validated['slug'],
            'excerpt' => trim((string) $validated['excerpt']) ?: null,
            'body' => $body,
            'status' => $status,
            'published_at' => $publishedAt,
            'featured_media_id' => $validated['featured_media_id'],
        ];
        $tagIds = array_map('intval', $validated['tagIds']);

        DB::transaction(function () use ($article, $attributes, $tagIds, $activityLogger): void {
            if ($article === null) {
                $article = Article::create([...$attributes, 'author_id' => Auth::id()]);
                $this->syncTags($article, $tagIds);
                $activityLogger->log('articles.created', $article, ['status' => $article->status->value, 'tags' => count($tagIds)]);
            } else {
                $article->fill($attributes);
                $changed = array_values(array_diff(array_keys($article->getDirty()), ['updated_at']));
                $article->save();

                if ($this->syncTags($article, $tagIds)) {
                    $changed[] = 'tags';
                }
                if ($changed !== []) {
                    $activityLogger->log('articles.updated', $article, ['fields' => $changed]);
                }
                if ($this->originalStatus !== $article->status->value) {
                    $activityLogger->log('articles.status_changed', $article, ['from' => $this->originalStatus, 'to' => $article->status->value]);
                }
            }

            $this->saveSeo($article, $activityLogger);
        });

        session()->flash('status', 'Artikel disimpan.');
        $this->redirectRoute('admin.articles.index');
    }

    public function render()
    {
        return view('livewire.admin.articles.form', [
            'statusOptions' => PublicationStatus::options(),
        ])->title($this->articleId === null ? 'Tambah Artikel' : 'Ubah Artikel');
    }

    /**
     * @return list<string>
     */
    protected function pickableMediaProperties(): array
    {
        return $this->seoEditable() ? ['featured_media_id', 'seo_og_image_id'] : ['featured_media_id'];
    }

    /**
     * Keeps links to soft-deleted tags (not selectable, but restored together with the tag).
     *
     * @param  list<int>  $tagIds
     */
    private function syncTags(Article $article, array $tagIds): bool
    {
        $trashedLinks = ArticleTag::onlyTrashed()
            ->whereIn('id', $article->tags()->withTrashed()->pluck('article_tags.id'))
            ->pluck('id')
            ->all();

        $changes = $article->tags()->sync(array_values(array_unique([...$tagIds, ...$trashedLinks])));

        return $changes['attached'] !== [] || $changes['detached'] !== [];
    }
}
