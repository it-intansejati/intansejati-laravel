<?php

namespace Tests\Feature\Admin;

use App\Enums\PublicationStatus;
use App\Livewire\Admin\ProductCategories\Form;
use App\Livewire\Admin\ProductCategories\Index;
use App\Models\Media;
use App\Models\ProductCategory;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\InteractsWithRoles;
use Tests\TestCase;

class ProductCategoryManagementTest extends TestCase
{
    use InteractsWithRoles, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRoles();
    }

    #[Test]
    public function category_screens_render_for_marketing_and_are_forbidden_for_content_editor(): void
    {
        $marketing = $this->userWithRole(Role::MARKETING);
        $parent = ProductCategory::factory()->create(['name' => 'Buku']);
        ProductCategory::factory()->create(['name' => 'Hardcover', 'parent_id' => $parent->id]);

        $this->actingAs($marketing);
        $this->get(route('admin.product-categories.index'))->assertOk()->assertSee('Buku')->assertSee('Hardcover');
        $this->get(route('admin.product-categories.create'))->assertOk();
        $this->get(route('admin.product-categories.edit', $parent))->assertOk();

        $this->actingAs($this->userWithRole(Role::CONTENT_EDITOR))->get(route('admin.product-categories.index'))->assertForbidden();
        $this->actingAs($this->userWithRole(Role::VIEWER))->get(route('admin.product-categories.edit', $parent))->assertForbidden();
    }

    #[Test]
    public function a_category_and_sub_category_are_created_with_generated_slug_media_and_audit(): void
    {
        $marketing = $this->userWithRole(Role::MARKETING);
        $media = Media::factory()->create();

        Livewire::actingAs($marketing)->test(Form::class)
            ->set('name', 'Buku dan Majalah')
            ->assertSet('slug', 'buku-dan-majalah')
            ->set('status', 'published')
            ->call('openMediaPicker', 'featured_media_id')
            ->call('pickMedia', $media->id)
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('admin.product-categories.index'));

        $parent = ProductCategory::query()->where('slug', 'buku-dan-majalah')->sole();
        $this->assertSame(PublicationStatus::Published, $parent->status);
        $this->assertSame($media->id, $parent->featured_media_id);
        $this->assertDatabaseHas('activity_logs', ['action' => 'product_categories.created', 'subject_type' => 'product_category', 'subject_id' => $parent->id]);

        Livewire::actingAs($marketing)->test(Form::class)
            ->set('name', 'Majalah')
            ->set('parent_id', $parent->id)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame($parent->id, ProductCategory::query()->where('slug', 'majalah')->value('parent_id'));
    }

    #[Test]
    public function slugs_are_validated_and_stay_reserved_after_deletion(): void
    {
        $marketing = $this->userWithRole(Role::MARKETING);
        ProductCategory::factory()->create(['slug' => 'kalender'])->delete();

        $form = Livewire::actingAs($marketing)->test(Form::class)->set('name', 'Kalender');

        $form->set('slug', 'Bukan Slug')->call('save')->assertHasErrors(['slug' => 'regex']);
        $form->set('slug', 'kalender')->call('save')->assertHasErrors(['slug' => 'unique']);
        $this->assertSame(0, ProductCategory::query()->count());
    }

    #[Test]
    public function nesting_is_limited_to_two_levels(): void
    {
        $marketing = $this->userWithRole(Role::MARKETING);
        $parent = ProductCategory::factory()->create();
        $child = ProductCategory::factory()->create(['parent_id' => $parent->id]);
        $other = ProductCategory::factory()->create();
        $deletedTop = ProductCategory::factory()->create();
        $deletedTop->delete();

        Livewire::actingAs($marketing)->test(Form::class)
            ->set('name', 'Cucu')
            ->set('parent_id', $child->id)->call('save')->assertHasErrors(['parent_id' => 'exists'])
            ->set('parent_id', $deletedTop->id)->call('save')->assertHasErrors(['parent_id' => 'exists']);

        Livewire::actingAs($marketing)->test(Form::class, ['category' => $parent])
            ->assertSet('hasChildren', true)
            ->set('parent_id', $other->id)->call('save')->assertHasErrors(['parent_id' => 'prohibited']);

        Livewire::actingAs($marketing)->test(Form::class, ['category' => $other])
            ->set('parent_id', $other->id)->call('save')->assertHasErrors(['parent_id' => 'not_in']);

        $this->assertNull($parent->fresh()->parent_id);
        $this->assertNull($other->fresh()->parent_id);
    }

    #[Test]
    public function deletion_requires_no_sub_categories_and_restore_requires_an_active_parent(): void
    {
        $marketing = $this->userWithRole(Role::MARKETING);
        $parent = ProductCategory::factory()->create(['name' => 'Induk']);
        $child = ProductCategory::factory()->create(['name' => 'Anak', 'parent_id' => $parent->id]);

        $index = Livewire::actingAs($marketing)->test(Index::class);

        $index->call('delete', $parent->id)
            ->assertSet('errorMessage', 'Kategori "Induk" masih memiliki 1 sub-kategori. Pindahkan atau hapus sub-kategori terlebih dahulu.');
        $this->assertNotSoftDeleted($parent);

        $index->call('delete', $child->id)->call('delete', $parent->id);
        $this->assertSoftDeleted($child);
        $this->assertSoftDeleted($parent);
        $this->assertDatabaseHas('activity_logs', ['action' => 'product_categories.deleted', 'subject_id' => $child->id]);

        $index->call('restore', $child->id)
            ->assertSet('errorMessage', 'Induk kategori "Anak" sedang terhapus. Pulihkan induknya terlebih dahulu.');
        $this->assertSoftDeleted($child);

        $index->call('restore', $parent->id)->call('restore', $child->id)->assertSet('errorMessage', null);
        $this->assertNotSoftDeleted($child);
        $this->assertDatabaseHas('activity_logs', ['action' => 'product_categories.restored', 'subject_id' => $child->id]);
    }

    #[Test]
    public function index_lists_trashed_categories_separately_and_searches(): void
    {
        $marketing = $this->userWithRole(Role::MARKETING);
        ProductCategory::factory()->create(['name' => 'Kalender Meja']);
        ProductCategory::factory()->create(['name' => 'Brosur'])->delete();

        Livewire::actingAs($marketing)->test(Index::class)
            ->assertSee('Kalender Meja')->assertDontSee('Brosur')
            ->set('trashed', true)->assertSee('Brosur')->assertDontSee('Kalender Meja')
            ->set('trashed', false)->set('search', 'kalender')->assertSee('Kalender Meja');
    }
}
