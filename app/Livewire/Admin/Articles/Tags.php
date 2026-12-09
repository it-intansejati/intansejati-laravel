<?php

namespace App\Livewire\Admin\Articles;

use App\Models\ArticleTag;
use App\Services\ActivityLogger;
use App\Support\ContentSlug;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.admin')]
#[Title('Tag Artikel')]
class Tags extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: false)]
    public bool $trashed = false;

    /** null = form closed, 0 = new tag, >0 = editing that tag */
    #[Locked]
    public ?int $editingId = null;

    public string $name = '';

    public string $slug = '';

    public bool $slugEdited = false;

    public ?string $notice = null;

    public function mount(): void
    {
        $this->authorize('viewAny', ArticleTag::class);
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'trashed'], true)) {
            $this->resetPage();
        }
    }

    /**
     * @return LengthAwarePaginator<int, ArticleTag>
     */
    #[Computed]
    public function tags(): LengthAwarePaginator
    {
        $search = trim($this->search);

        return ArticleTag::query()
            ->withCount('articles')
            ->when($this->trashed, fn ($query) => $query->onlyTrashed())
            ->when($search !== '', function ($query) use ($search): void {
                $term = '%'.addcslashes($search, '%_\\').'%';
                $query->where(fn ($inner) => $inner->where('name', 'like', $term)->orWhere('slug', 'like', $term));
            })
            ->orderBy('name')
            ->paginate(30);
    }

    public function updatedName(string $value): void
    {
        if (! $this->slugEdited) {
            $this->slug = ContentSlug::make($value);
        }
    }

    public function updatedSlug(): void
    {
        $this->slugEdited = true;
    }

    public function create(): void
    {
        $this->authorize('create', ArticleTag::class);
        $this->resetForm();
        $this->editingId = 0;
    }

    public function edit(int $tagId): void
    {
        $tag = ArticleTag::query()->findOrFail($tagId);
        $this->authorize('update', $tag);

        $this->resetForm();
        $this->editingId = $tag->id;
        $this->name = $tag->name;
        $this->slug = $tag->slug;
        $this->slugEdited = true;
    }

    public function cancel(): void
    {
        $this->resetForm();
    }

    public function save(ActivityLogger $activityLogger): void
    {
        abort_if($this->editingId === null, 400);
        $tag = $this->editingId === 0 ? null : ArticleTag::query()->findOrFail($this->editingId);
        $tag === null ? $this->authorize('create', ArticleTag::class) : $this->authorize('update', $tag);

        $this->slug = trim($this->slug);
        $validated = $this->validate(
            [
                'name' => ['required', 'string', 'max:191'],
                'slug' => ContentSlug::rules('article_tags', $tag?->id),
            ],
            ['name.required' => 'Nama tag wajib diisi.', ...ContentSlug::messages()],
        );

        if ($tag === null) {
            $tag = ArticleTag::create($validated);
            $activityLogger->log('article_tags.created', $tag);
            $this->notice = "Tag \"{$tag->name}\" ditambahkan.";
        } else {
            $tag->fill($validated);
            $changed = array_values(array_diff(array_keys($tag->getDirty()), ['updated_at']));
            $tag->save();
            if ($changed !== []) {
                $activityLogger->log('article_tags.updated', $tag, ['fields' => $changed]);
            }
            $this->notice = "Tag \"{$tag->name}\" disimpan.";
        }

        $this->resetForm();
        unset($this->tags);
    }

    /**
     * Soft delete: the tag disappears from articles on the public site but links are kept for a restore.
     */
    public function delete(int $tagId, ActivityLogger $activityLogger): void
    {
        $tag = ArticleTag::query()->findOrFail($tagId);
        $this->authorize('delete', $tag);

        $articleCount = $tag->articles()->count();
        $tag->delete();
        $activityLogger->log('article_tags.deleted', $tag, ['slug' => $tag->slug, 'articles' => $articleCount]);

        $this->notice = "Tag \"{$tag->name}\" dihapus".($articleCount > 0 ? " dan tidak lagi tampil di {$articleCount} artikel" : '').'. Tag dapat dipulihkan.';
        unset($this->tags);
    }

    public function restore(int $tagId, ActivityLogger $activityLogger): void
    {
        $tag = ArticleTag::onlyTrashed()->findOrFail($tagId);
        $this->authorize('restore', $tag);

        $tag->restore();
        $activityLogger->log('article_tags.restored', $tag);

        $this->notice = "Tag \"{$tag->name}\" dipulihkan.";
        unset($this->tags);
    }

    public function render()
    {
        return view('livewire.admin.articles.tags');
    }

    private function resetForm(): void
    {
        $this->reset('editingId', 'name', 'slug', 'slugEdited');
        $this->resetValidation();
    }
}
