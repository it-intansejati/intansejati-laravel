<?php

namespace App\Livewire\Admin\Articles;

use App\Enums\PublicationStatus;
use App\Models\Article;
use App\Models\ArticleCategory;
use App\Services\ActivityLogger;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.admin')]
#[Title('Artikel')]
class Index extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $search = '';

    /** draft | published | archived | trashed | '' */
    #[Url(except: '')]
    public string $status = '';

    #[Url(except: '')]
    public string $category = '';

    public ?string $notice = null;

    public ?string $errorMessage = null;

    public function mount(): void
    {
        $this->authorize('viewAny', Article::class);
        $this->notice = session('status');
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'status', 'category'], true)) {
            $this->resetPage();
        }
    }

    /**
     * @return Collection<int, ArticleCategory>
     */
    #[Computed]
    public function categoryOptions(): Collection
    {
        return ArticleCategory::query()->orderBy('sort_order')->orderBy('name')->get(['id', 'name']);
    }

    /**
     * @return LengthAwarePaginator<int, Article>
     */
    #[Computed]
    public function articles(): LengthAwarePaginator
    {
        $search = trim($this->search);

        return Article::query()
            ->with(['category' => fn ($query) => $query->withTrashed()->select('id', 'name'), 'author:id,name'])
            ->when($this->status === 'trashed', fn ($query) => $query->onlyTrashed())
            ->when(PublicationStatus::tryFrom($this->status) !== null, fn ($query) => $query->where('status', $this->status))
            ->when(ctype_digit($this->category), fn ($query) => $query->where('article_category_id', (int) $this->category))
            ->when($search !== '', function ($query) use ($search): void {
                $term = '%'.addcslashes($search, '%_\\').'%';
                $query->where(fn ($inner) => $inner->where('title', 'like', $term)->orWhere('slug', 'like', $term));
            })
            ->latest('updated_at')
            ->paginate(15);
    }

    public function delete(int $articleId, ActivityLogger $activityLogger): void
    {
        $article = Article::query()->findOrFail($articleId);
        $this->authorize('delete', $article);

        $article->delete();
        $activityLogger->log('articles.deleted', $article, ['slug' => $article->slug]);

        $this->notice = "Artikel \"{$article->title}\" dihapus. Slug tetap dicadangkan; artikel dapat dipulihkan.";
        $this->errorMessage = null;
        unset($this->articles);
    }

    public function restore(int $articleId, ActivityLogger $activityLogger): void
    {
        $article = Article::onlyTrashed()->findOrFail($articleId);
        $this->authorize('restore', $article);

        if (! ArticleCategory::query()->whereKey($article->article_category_id)->exists()) {
            $this->errorMessage = "Kategori artikel \"{$article->title}\" sedang terhapus. Pulihkan kategorinya terlebih dahulu.";
            $this->notice = null;

            return;
        }

        $article->restore();
        $activityLogger->log('articles.restored', $article);

        $this->notice = "Artikel \"{$article->title}\" dipulihkan sebagai {$article->status->label()}.";
        $this->errorMessage = null;
        unset($this->articles);
    }

    public function render()
    {
        return view('livewire.admin.articles.index');
    }
}
