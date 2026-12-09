<?php

namespace Tests\Feature\Admin;

use App\Enums\PublicationStatus;
use App\Livewire\Admin\Articles\Categories;
use App\Livewire\Admin\Articles\Form;
use App\Livewire\Admin\Articles\Index;
use App\Livewire\Admin\Articles\Tags;
use App\Models\ActivityLog;
use App\Models\Article;
use App\Models\ArticleCategory;
use App\Models\ArticleTag;
use App\Models\Permission;
use App\Models\Role;
use App\Models\SeoMetadata;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\InteractsWithRoles;
use Tests\TestCase;

class ArticleManagementTest extends TestCase
{
    use InteractsWithRoles, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRoles();
    }

    #[Test]
    public function article_screens_render_for_content_editor_and_are_forbidden_for_sales(): void
    {
        $editor = $this->userWithRole(Role::CONTENT_EDITOR);
        $article = Article::factory()->create(['title' => 'Kunjungan Pabrik']);
        ArticleTag::factory()->create(['name' => 'pameran']);

        $this->actingAs($editor);
        $this->get(route('admin.articles.index'))->assertOk()->assertSee('Kunjungan Pabrik');
        $this->get(route('admin.articles.create'))->assertOk();
        $this->get(route('admin.articles.edit', $article))->assertOk()->assertSee('Kunjungan Pabrik');
        $this->get(route('admin.articles.categories'))->assertOk()->assertSee($article->category->name);
        $this->get(route('admin.articles.tags'))->assertOk()->assertSee('pameran');

        $this->actingAs($this->userWithRole(Role::SALES))->get(route('admin.articles.index'))->assertForbidden();
        $this->actingAs($this->userWithRole(Role::SALES))->get(route('admin.articles.tags'))->assertForbidden();
    }

    #[Test]
    public function an_article_is_created_with_category_tags_sanitised_body_author_and_audit(): void
    {
        $editor = $this->userWithRole(Role::CONTENT_EDITOR);
        $category = ArticleCategory::factory()->create();
        $existingTag = ArticleTag::factory()->create(['name' => 'Pameran', 'slug' => 'pameran']);

        Livewire::actingAs($editor)->test(Form::class)
            ->set('title', 'Pameran Grafika 2026')
            ->assertSet('slug', 'pameran-grafika-2026')
            ->set('article_category_id', $category->id)
            ->set('newTag', 'pameran')->call('addTag')
            ->assertSet('tagIds', [$existingTag->id])
            ->set('newTag', 'Teknologi Cetak')->call('addTag')
            ->assertSet('newTag', '')
            ->set('body', '<p>Kami <a href="javascript:alert(1)">hadir</a><script>x()</script></p>')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('admin.articles.index'));

        $newTag = ArticleTag::query()->where('slug', 'teknologi-cetak')->sole();
        $this->assertDatabaseHas('activity_logs', ['action' => 'article_tags.created', 'subject_id' => $newTag->id]);

        $article = Article::query()->where('slug', 'pameran-grafika-2026')->sole();
        $this->assertSame('<p>Kami <a>hadir</a></p>', $article->body);
        $this->assertSame($category->id, $article->article_category_id);
        $this->assertSame($editor->id, $article->author_id);
        $this->assertSame(PublicationStatus::Draft, $article->status);
        $this->assertEqualsCanonicalizing([$existingTag->id, $newTag->id], $article->tags()->pluck('article_tags.id')->all());
        $this->assertSame(2, ActivityLog::query()->where('action', 'articles.created')->sole()->properties['tags']);
    }

    #[Test]
    public function body_category_and_tags_are_validated(): void
    {
        $editor = $this->userWithRole(Role::CONTENT_EDITOR);
        $inactive = ArticleCategory::factory()->create(['status' => ArticleCategory::STATUS_INACTIVE]);
        $deletedTag = ArticleTag::factory()->create(['name' => 'Lama', 'slug' => 'lama']);
        $deletedTag->delete();

        $form = Livewire::actingAs($editor)->test(Form::class)->set('title', 'Artikel Uji');

        $form->call('save')->assertHasErrors(['body' => 'required', 'article_category_id' => 'required']);
        $form->set('article_category_id', $inactive->id)->set('tagIds', [$deletedTag->id])->set('body', '<script>alert(1)</script>')
            ->call('save')->assertHasErrors(['article_category_id' => 'exists', 'tagIds.0' => 'exists']);

        $form->set('article_category_id', ArticleCategory::factory()->create()->id)->set('tagIds', [])
            ->call('save')->assertHasErrors('body');

        $form->set('newTag', 'Lama')->call('addTag')->assertHasErrors('newTag');
        $form->set('newTag', '!!!')->call('addTag')->assertHasErrors('newTag');

        $this->assertSame(0, Article::query()->count());
        $this->assertSame(1, ArticleTag::withTrashed()->count());
    }

    #[Test]
    public function an_inactive_category_stays_valid_for_articles_that_already_use_it(): void
    {
        $editor = $this->userWithRole(Role::CONTENT_EDITOR);
        $article = Article::factory()->create();
        $article->category->update(['status' => ArticleCategory::STATUS_INACTIVE]);

        Livewire::actingAs($editor)->test(Form::class, ['article' => $article])
            ->set('title', 'Judul Baru')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('Judul Baru', $article->fresh()->title);
        $this->assertSame(['title'], ActivityLog::query()->where('action', 'articles.updated')->sole()->properties['fields']);
    }

    #[Test]
    public function publishing_requires_articles_publish_and_scheduled_articles_are_not_live(): void
    {
        $editor = $this->userWithRole(Role::CONTENT_EDITOR);
        $article = Article::factory()->create();

        Livewire::actingAs($editor)->test(Form::class, ['article' => $article])
            ->set('status', 'published')->set('published_at', '2099-01-01T08:00')
            ->call('save')->assertHasNoErrors();

        $article->refresh();
        $this->assertSame('2099-01-01 01:00:00', $article->published_at->format('Y-m-d H:i:s'));
        $this->assertSame(0, Article::query()->published()->count());
        $this->assertDatabaseHas('activity_logs', ['action' => 'articles.status_changed', 'subject_id' => $article->id]);

        Role::query()->where('slug', Role::CONTENT_EDITOR)->first()->permissions()
            ->detach(Permission::query()->where('slug', 'articles.publish')->value('id'));
        $editor->forgetResolvedPermissions();

        Livewire::actingAs($editor)->test(Form::class, ['article' => $article])
            ->assertSet('canPublish', false)
            ->set('status', 'archived')->call('save')->assertForbidden();
        $this->assertSame(PublicationStatus::Published, $article->fresh()->status);
    }

    #[Test]
    public function links_to_deleted_tags_survive_an_edit_and_tag_changes_are_logged(): void
    {
        $editor = $this->userWithRole(Role::CONTENT_EDITOR);
        $article = Article::factory()->create();
        [$kept, $deleted, $added] = ArticleTag::factory()->count(3)->create()->all();
        $article->tags()->attach([$kept->id, $deleted->id]);
        $deleted->delete();

        Livewire::actingAs($editor)->test(Form::class, ['article' => $article])
            ->assertSet('tagIds', [$kept->id])
            ->set('tagIds', [$added->id])
            ->call('save')
            ->assertHasNoErrors();

        $this->assertEqualsCanonicalizing([$deleted->id, $added->id], $article->tags()->withTrashed()->pluck('article_tags.id')->all());
        $this->assertSame(['tags'], ActivityLog::query()->where('action', 'articles.updated')->sole()->properties['fields']);
    }

    #[Test]
    public function seo_fields_are_saved_only_with_seo_update(): void
    {
        $article = Article::factory()->create();

        Livewire::actingAs($this->userWithRole(Role::CONTENT_EDITOR))->test(Form::class, ['article' => $article])
            ->set('seo_meta_title', 'Tidak Tersimpan')->call('save')->assertHasNoErrors();
        $this->assertSame(0, SeoMetadata::query()->count());

        Livewire::actingAs($this->userWithRole(Role::MARKETING))->test(Form::class, ['article' => $article])
            ->set('seo_meta_title', 'Judul SEO')->call('save')->assertHasNoErrors();
        $this->assertSame('Judul SEO', SeoMetadata::query()->where('seoable_type', 'article')->value('meta_title'));
    }

    #[Test]
    public function categories_are_managed_inline_and_cannot_be_deleted_while_used(): void
    {
        $editor = $this->userWithRole(Role::CONTENT_EDITOR);
        $used = ArticleCategory::factory()->create(['name' => 'Berita Perusahaan']);
        $article = Article::factory()->create(['article_category_id' => $used->id]);

        $page = Livewire::actingAs($editor)->test(Categories::class);

        $page->call('create')->set('name', 'Siaran Pers')->assertSet('slug', 'siaran-pers')
            ->set('status', ArticleCategory::STATUS_INACTIVE)->call('save')->assertHasNoErrors()->assertSet('editingId', null);
        $created = ArticleCategory::query()->where('slug', 'siaran-pers')->sole();
        $this->assertFalse($created->isActive());
        $this->assertDatabaseHas('activity_logs', ['action' => 'article_categories.created', 'subject_id' => $created->id]);

        $page->call('edit', $created->id)->set('status', ArticleCategory::STATUS_ACTIVE)->call('save')->assertHasNoErrors();
        $this->assertTrue($created->fresh()->isActive());

        $page->call('delete', $used->id)
            ->assertSet('errorMessage', 'Kategori "Berita Perusahaan" masih dipakai 1 artikel. Pindahkan artikel ke kategori lain atau nonaktifkan kategori ini.');
        $this->assertNotSoftDeleted($used);

        $page->call('create')->set('name', 'X')->set('slug', 'siaran-pers')->call('save')->assertHasErrors(['slug' => 'unique']);

        $article->delete();
        $page->call('cancel')->call('delete', $used->id);
        $this->assertSoftDeleted($used);

        Livewire::actingAs($editor)->test(Index::class)->call('restore', $article->id)
            ->assertSet('errorMessage', "Kategori artikel \"{$article->title}\" sedang terhapus. Pulihkan kategorinya terlebih dahulu.");
        $this->assertSoftDeleted($article);

        $page->call('restore', $used->id);
        Livewire::actingAs($editor)->test(Index::class)->call('restore', $article->id)->assertSet('errorMessage', null);
        $this->assertNotSoftDeleted($article);
    }

    #[Test]
    public function tags_are_managed_inline_and_soft_deleted(): void
    {
        $editor = $this->userWithRole(Role::CONTENT_EDITOR);
        $tag = ArticleTag::factory()->create(['name' => 'Ekspor', 'slug' => 'ekspor']);
        Article::factory()->create()->tags()->attach($tag);

        $page = Livewire::actingAs($editor)->test(Tags::class);
        $page->call('create')->set('name', 'Sertifikasi')->call('save')->assertHasNoErrors();
        $this->assertDatabaseHas('article_tags', ['slug' => 'sertifikasi']);

        $page->call('edit', $tag->id)->set('name', 'Ekspor Asia')->call('save')->assertHasNoErrors();
        $this->assertSame('Ekspor Asia', $tag->fresh()->name);
        $this->assertSame('ekspor', $tag->fresh()->slug, 'Renaming keeps the existing slug unless it is edited.');

        $page->call('delete', $tag->id)->assertSet('notice', 'Tag "Ekspor Asia" dihapus dan tidak lagi tampil di 1 artikel. Tag dapat dipulihkan.');
        $this->assertSoftDeleted($tag);
        $this->assertDatabaseHas('article_tag', ['tag_id' => $tag->id]);

        $page->set('trashed', true)->assertSee('Ekspor Asia')->call('restore', $tag->id);
        $this->assertNotSoftDeleted($tag);
        $this->assertDatabaseHas('activity_logs', ['action' => 'article_tags.restored', 'subject_id' => $tag->id]);
    }

    #[Test]
    public function a_viewer_with_only_articles_view_cannot_manage_anything(): void
    {
        $viewer = $this->userWithRole(Role::VIEWER);
        Role::query()->where('slug', Role::VIEWER)->first()->permissions()->attach(Permission::query()->where('slug', 'articles.view')->value('id'));
        $viewer->forgetResolvedPermissions();
        $article = Article::factory()->create();
        $tag = ArticleTag::factory()->create();

        $this->actingAs($viewer)->get(route('admin.articles.index'))->assertOk();
        $this->actingAs($viewer)->get(route('admin.articles.edit', $article))->assertForbidden();
        Livewire::actingAs($viewer)->test(Index::class)->call('delete', $article->id)->assertForbidden();
        Livewire::actingAs($viewer)->test(Tags::class)->call('create')->assertForbidden();
        Livewire::actingAs($viewer)->test(Tags::class)->call('delete', $tag->id)->assertForbidden();
        Livewire::actingAs($viewer)->test(Categories::class)->call('edit', $article->article_category_id)->assertForbidden();

        $this->assertNotSoftDeleted($article);
        $this->assertNotSoftDeleted($tag);
    }
}
