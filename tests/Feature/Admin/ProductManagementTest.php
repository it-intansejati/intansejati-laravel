<?php

namespace Tests\Feature\Admin;

use App\Enums\PublicationStatus;
use App\Livewire\Admin\Products\Form;
use App\Livewire\Admin\Products\Index;
use App\Models\ActivityLog;
use App\Models\Media;
use App\Models\Permission;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductImage;
use App\Models\ProductSpecification;
use App\Models\Role;
use App\Models\SeoMetadata;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\InteractsWithRoles;
use Tests\TestCase;

class ProductManagementTest extends TestCase
{
    use InteractsWithRoles, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRoles();
    }

    #[Test]
    public function product_screens_render_for_marketing_and_are_forbidden_for_content_editor(): void
    {
        $marketing = $this->userWithRole(Role::MARKETING);
        $category = ProductCategory::factory()->create(['name' => 'Kalender']);
        $product = Product::factory()->create(['name' => 'Kalender Dinding']);
        $product->categories()->attach($category);

        $this->actingAs($marketing);
        $this->get(route('admin.products.index'))->assertOk()->assertSee('Kalender Dinding')->assertSee('Kalender');
        $this->get(route('admin.products.create'))->assertOk();
        $this->get(route('admin.products.edit', $product))->assertOk()->assertSee('Spesifikasi')->assertSee('SEO');

        $this->actingAs($this->userWithRole(Role::CONTENT_EDITOR))->get(route('admin.products.index'))->assertForbidden();
    }

    #[Test]
    public function a_product_is_created_with_categories_gallery_specifications_and_audit(): void
    {
        $marketing = $this->userWithRole(Role::MARKETING);
        $parent = ProductCategory::factory()->create();
        $child = ProductCategory::factory()->create(['parent_id' => $parent->id]);
        [$first, $second] = Media::factory()->count(2)->create()->all();

        Livewire::actingAs($marketing)->test(Form::class)
            ->set('name', 'Buku Hardcover')
            ->assertSet('slug', 'buku-hardcover')
            ->set('sku', '  HC-001 ')
            ->set('description', '<p onclick="x()">Sampul <script>alert(1)</script>keras</p>')
            ->set('categoryIds', [(string) $parent->id, (string) $child->id])
            ->call('openMediaPicker', 'gallery')->call('pickMedia', $first->id)
            ->call('openMediaPicker', 'gallery')->call('pickMedia', $second->id)
            ->call('openMediaPicker', 'gallery')->call('pickMedia', $first->id)
            ->assertCount('images', 2)
            ->call('moveImage', 1, 'up')
            ->call('featureImage', 1)
            ->set('images.0.caption', 'Tampak depan')
            ->call('addSpecification')->set('specifications.0.label', 'Ukuran')->set('specifications.0.value', '21 x 29,7')->set('specifications.0.unit', 'cm')
            ->call('addSpecification')->set('specifications.1.label', 'Jilid')->set('specifications.1.value', 'Hardcover')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('admin.products.index'));

        $product = Product::query()->where('slug', 'buku-hardcover')->sole();
        $this->assertSame('HC-001', $product->sku);
        $this->assertSame('<p>Sampul keras</p>', $product->description);
        $this->assertSame(PublicationStatus::Draft, $product->status);
        $this->assertSame($marketing->id, $product->created_by);
        $this->assertEqualsCanonicalizing([$parent->id, $child->id], $product->categories()->pluck('product_categories.id')->all());

        $images = $product->images()->get();
        $this->assertSame([$second->id, $first->id], $images->pluck('media_id')->all());
        $this->assertSame([0, 1], $images->pluck('sort_order')->all());
        $this->assertSame([false, true], $images->pluck('is_featured')->all());
        $this->assertSame('Tampak depan', $images[0]->caption);

        $specifications = $product->specifications()->get();
        $this->assertSame(['Ukuran', 'Jilid'], $specifications->pluck('label')->all());
        $this->assertSame(['cm', null], $specifications->pluck('unit')->all());

        $log = ActivityLog::query()->where('action', 'products.created')->sole();
        $this->assertSame($product->id, (int) $log->subject_id);
        $this->assertSame(2, $log->properties['images']);
    }

    #[Test]
    public function slug_and_sku_stay_reserved_after_deletion_and_specification_rows_are_validated(): void
    {
        $marketing = $this->userWithRole(Role::MARKETING);
        Product::factory()->create(['slug' => 'brosur-lipat', 'sku' => 'BR-01'])->delete();
        $deletedCategory = ProductCategory::factory()->create();
        $deletedCategory->delete();

        Livewire::actingAs($marketing)->test(Form::class)
            ->set('name', 'Brosur Lipat')
            ->set('sku', 'BR-01')
            ->set('categoryIds', [$deletedCategory->id])
            ->call('addSpecification')
            ->call('save')
            ->assertHasErrors([
                'slug' => 'unique',
                'sku' => 'unique',
                'categoryIds.0' => 'exists',
                'specifications.0.label' => 'required',
                'specifications.0.value' => 'required',
            ]);

        $this->assertSame(0, Product::query()->count());
    }

    #[Test]
    public function changing_status_requires_publish_and_featuring_requires_feature_permission(): void
    {
        $marketing = $this->userWithRole(Role::MARKETING);
        $marketingRole = Role::query()->where('slug', Role::MARKETING)->first();
        $marketingRole->permissions()->detach(Permission::query()->whereIn('slug', ['products.publish', 'products.feature'])->pluck('id'));
        $marketing->forgetResolvedPermissions();
        $product = Product::factory()->create();

        Livewire::actingAs($marketing)->test(Form::class, ['product' => $product])
            ->assertSet('canPublish', false)
            ->set('status', 'published')->call('save')->assertForbidden();

        Livewire::actingAs($marketing)->test(Form::class, ['product' => $product])
            ->assertSet('canFeature', false)
            ->set('is_featured', true)->call('save')->assertForbidden();

        $product->refresh();
        $this->assertSame(PublicationStatus::Draft, $product->status);
        $this->assertFalse($product->is_featured);
    }

    #[Test]
    public function publishing_and_featuring_with_permission_are_logged(): void
    {
        $marketing = $this->userWithRole(Role::MARKETING);
        $product = Product::factory()->create();

        Livewire::actingAs($marketing)->test(Form::class, ['product' => $product])
            ->set('status', 'published')
            ->set('published_at', '2026-12-01T09:00')
            ->set('is_featured', true)
            ->call('save')
            ->assertHasNoErrors();

        $product->refresh();
        $this->assertSame('2026-12-01 02:00:00', $product->published_at->format('Y-m-d H:i:s'));
        $this->assertTrue($product->is_featured);
        $this->assertDatabaseHas('activity_logs', ['action' => 'products.status_changed', 'subject_id' => $product->id]);
        $this->assertDatabaseHas('activity_logs', ['action' => 'products.featured_changed', 'subject_id' => $product->id]);
        $this->assertSame(0, Product::query()->published()->count(), 'A future publish time is a schedule, not live.');
    }

    #[Test]
    public function editing_syncs_gallery_and_specifications_and_unchanged_saves_are_not_logged(): void
    {
        $marketing = $this->userWithRole(Role::MARKETING);
        $product = Product::factory()->create();
        $kept = ProductImage::factory()->create(['product_id' => $product->id, 'sort_order' => 0]);
        $removed = ProductImage::factory()->create(['product_id' => $product->id, 'sort_order' => 1]);
        ProductSpecification::factory()->create(['product_id' => $product->id, 'label' => 'Kertas', 'value' => 'HVS', 'sort_order' => 0]);
        ProductSpecification::factory()->create(['product_id' => $product->id, 'label' => 'Warna', 'value' => '4/4', 'sort_order' => 1]);

        Livewire::actingAs($marketing)->test(Form::class, ['product' => $product])->call('save')->assertHasNoErrors();
        $this->assertDatabaseMissing('activity_logs', ['action' => 'products.updated', 'subject_id' => $product->id]);

        Livewire::actingAs($marketing)->test(Form::class, ['product' => $product])
            ->assertCount('images', 2)
            ->call('removeImage', 1)
            ->call('moveSpecification', 1, 'up')
            ->call('removeSpecification', 1)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame([$kept->id], $product->images()->pluck('id')->all(), 'The kept image row is updated in place, not recreated.');
        $this->assertDatabaseMissing('product_images', ['id' => $removed->id]);
        $this->assertSame(['Warna'], $product->specifications()->pluck('label')->all());

        $log = ActivityLog::query()->where('action', 'products.updated')->sole();
        $this->assertSame(['images', 'specifications'], $log->properties['fields']);
    }

    #[Test]
    public function links_to_deleted_categories_survive_an_edit(): void
    {
        $marketing = $this->userWithRole(Role::MARKETING);
        $active = ProductCategory::factory()->create();
        $deleted = ProductCategory::factory()->create();
        $product = Product::factory()->create();
        $product->categories()->attach([$active->id, $deleted->id]);
        $deleted->delete();

        Livewire::actingAs($marketing)->test(Form::class, ['product' => $product])
            ->assertSet('categoryIds', [$active->id])
            ->set('categoryIds', [])
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame([$deleted->id], $product->categories()->withTrashed()->pluck('product_categories.id')->all());
    }

    #[Test]
    public function gallery_rules_cannot_be_bypassed_from_the_browser(): void
    {
        $marketing = $this->userWithRole(Role::MARKETING);
        [$first, $second] = Media::factory()->count(2)->create()->all();

        Livewire::actingAs($marketing)->test(Form::class)->call('clearMedia', 'gallery')->assertForbidden();

        $component = Livewire::actingAs($marketing)->test(Form::class)->set('name', 'Map Folder');

        $component->set('images', [
            ['media_id' => $first->id, 'caption' => '', 'alt_text' => '', 'is_featured' => true],
            ['media_id' => $second->id, 'caption' => '', 'alt_text' => '', 'is_featured' => true],
        ])->call('save')->assertHasErrors('images');

        $component->set('images', [
            ['media_id' => $first->id, 'caption' => '', 'alt_text' => '', 'is_featured' => false],
            ['media_id' => $first->id, 'caption' => '', 'alt_text' => '', 'is_featured' => false],
        ])->call('save')->assertHasErrors('images.0.media_id');

        $this->assertSame(0, Product::query()->count());
    }

    #[Test]
    public function seo_is_saved_for_marketing(): void
    {
        $marketing = $this->userWithRole(Role::MARKETING);
        $product = Product::factory()->create();

        Livewire::actingAs($marketing)->test(Form::class, ['product' => $product])
            ->set('seo_meta_title', 'Buku Hardcover Custom')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('Buku Hardcover Custom', SeoMetadata::query()->where('seoable_type', 'product')->where('seoable_id', $product->id)->value('meta_title'));
    }

    #[Test]
    public function products_are_soft_deleted_restored_and_filtered(): void
    {
        $marketing = $this->userWithRole(Role::MARKETING);
        $category = ProductCategory::factory()->create();
        $calendar = Product::factory()->create(['name' => 'Kalender Meja', 'sku' => 'KM-77']);
        $calendar->categories()->attach($category);
        Product::factory()->create(['name' => 'Agenda Kulit', 'is_featured' => true]);

        $index = Livewire::actingAs($marketing)->test(Index::class);
        $index->set('search', 'KM-77')->assertSee('Kalender Meja')->assertDontSee('Agenda Kulit');
        $index->set('search', '')->set('category', (string) $category->id)->assertSee('Kalender Meja')->assertDontSee('Agenda Kulit');
        $index->set('category', '')->set('featuredOnly', true)->assertSee('Agenda Kulit')->assertDontSee('Kalender Meja');

        $index->set('featuredOnly', false)->call('delete', $calendar->id);
        $this->assertSoftDeleted($calendar);
        $this->assertDatabaseHas('activity_logs', ['action' => 'products.deleted', 'subject_id' => $calendar->id]);
        $this->actingAs($marketing)->get(route('admin.products.edit', $calendar->id))->assertNotFound();

        $index->set('status', 'trashed')->assertSee('Kalender Meja')->call('restore', $calendar->id);
        $this->assertNotSoftDeleted($calendar);
        $this->assertDatabaseHas('activity_logs', ['action' => 'products.restored', 'subject_id' => $calendar->id]);
    }

    #[Test]
    public function a_viewer_with_only_products_view_cannot_delete(): void
    {
        $viewer = $this->userWithRole(Role::VIEWER);
        Role::query()->where('slug', Role::VIEWER)->first()->permissions()->attach(Permission::query()->where('slug', 'products.view')->value('id'));
        $viewer->forgetResolvedPermissions();
        $product = Product::factory()->create();

        Livewire::actingAs($viewer)->test(Index::class)->call('delete', $product->id)->assertForbidden();
        $this->actingAs($viewer)->get(route('admin.products.edit', $product))->assertForbidden();

        $this->assertNotSoftDeleted($product);
    }
}
