<?php

namespace App\Livewire\Admin\Articles;

use App\Models\ArticleCategory;
use App\Services\ActivityLogger;
use App\Support\ContentSlug;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.admin')]
#[Title('Kategori Artikel')]
class Categories extends Component
{
    #[Url(except: false)]
    public bool $trashed = false;

    /** null = form closed, 0 = new category, >0 = editing that category */
    #[Locked]
    public ?int $editingId = null;

    public string $name = '';

    public string $slug = '';

    public bool $slugEdited = false;

    public string $description = '';

    public string $status = ArticleCategory::STATUS_ACTIVE;

    public int $sort_order = 0;

    public ?string $notice = null;

    public ?string $errorMessage = null;

    public function mount(): void
    {
        $this->authorize('viewAny', ArticleCategory::class);
    }

    /**
     * @return Collection<int, ArticleCategory>
     */
    #[Computed]
    public function categories(): Collection
    {
        return ArticleCategory::query()
            ->withCount('articles')
            ->when($this->trashed, fn ($query) => $query->onlyTrashed())
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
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
        $this->authorize('create', ArticleCategory::class);
        $this->resetForm();
        $this->editingId = 0;
    }

    public function edit(int $categoryId): void
    {
        $category = ArticleCategory::query()->findOrFail($categoryId);
        $this->authorize('update', $category);

        $this->resetForm();
        $this->editingId = $category->id;
        $this->name = $category->name;
        $this->slug = $category->slug;
        $this->slugEdited = true;
        $this->description = (string) $category->description;
        $this->status = $category->status;
        $this->sort_order = $category->sort_order;
    }

    public function cancel(): void
    {
        $this->resetForm();
    }

    public function save(ActivityLogger $activityLogger): void
    {
        abort_if($this->editingId === null, 400);
        $category = $this->editingId === 0 ? null : ArticleCategory::query()->findOrFail($this->editingId);
        $category === null ? $this->authorize('create', ArticleCategory::class) : $this->authorize('update', $category);

        $this->slug = trim($this->slug);
        $validated = $this->validate(
            [
                'name' => ['required', 'string', 'max:191'],
                'slug' => ContentSlug::rules('article_categories', $category?->id),
                'description' => ['nullable', 'string', 'max:2000'],
                'status' => ['required', Rule::in(array_keys(ArticleCategory::statusOptions()))],
                'sort_order' => ['required', 'integer', 'min:0', 'max:65535'],
            ],
            ['name.required' => 'Nama kategori wajib diisi.', ...ContentSlug::messages()],
        );
        $validated['description'] = trim((string) $validated['description']) ?: null;

        if ($category === null) {
            $category = ArticleCategory::create($validated);
            $activityLogger->log('article_categories.created', $category, ['status' => $category->status]);
            $this->notice = "Kategori \"{$category->name}\" ditambahkan.";
        } else {
            $category->fill($validated);
            $changed = array_values(array_diff(array_keys($category->getDirty()), ['updated_at']));
            $category->save();
            if ($changed !== []) {
                $activityLogger->log('article_categories.updated', $category, ['fields' => $changed]);
            }
            $this->notice = "Kategori \"{$category->name}\" disimpan.";
        }

        $this->errorMessage = null;
        $this->resetForm();
        unset($this->categories);
    }

    public function delete(int $categoryId, ActivityLogger $activityLogger): void
    {
        $category = ArticleCategory::query()->findOrFail($categoryId);
        $this->authorize('delete', $category);

        $articleCount = $category->articles()->count();
        if ($articleCount > 0) {
            $this->errorMessage = "Kategori \"{$category->name}\" masih dipakai {$articleCount} artikel. Pindahkan artikel ke kategori lain atau nonaktifkan kategori ini.";
            $this->notice = null;

            return;
        }

        $category->delete();
        $activityLogger->log('article_categories.deleted', $category, ['slug' => $category->slug]);

        $this->notice = "Kategori \"{$category->name}\" dihapus. Slug tetap dicadangkan; kategori dapat dipulihkan.";
        $this->errorMessage = null;
        unset($this->categories);
    }

    public function restore(int $categoryId, ActivityLogger $activityLogger): void
    {
        $category = ArticleCategory::onlyTrashed()->findOrFail($categoryId);
        $this->authorize('restore', $category);

        $category->restore();
        $activityLogger->log('article_categories.restored', $category);

        $this->notice = "Kategori \"{$category->name}\" dipulihkan.";
        $this->errorMessage = null;
        unset($this->categories);
    }

    public function render()
    {
        return view('livewire.admin.articles.categories');
    }

    private function resetForm(): void
    {
        $this->reset('editingId', 'name', 'slug', 'slugEdited', 'description', 'status', 'sort_order');
        $this->resetValidation();
    }
}
