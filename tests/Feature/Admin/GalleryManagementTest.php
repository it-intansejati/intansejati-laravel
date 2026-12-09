<?php

namespace Tests\Feature\Admin;

use App\Enums\PublicationStatus;
use App\Livewire\Admin\Galleries\Form;
use App\Livewire\Admin\Galleries\Index;
use App\Models\ActivityLog;
use App\Models\Gallery;
use App\Models\GalleryItem;
use App\Models\Media;
use App\Models\Permission;
use App\Models\Role;
use App\Models\SeoMetadata;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\InteractsWithRoles;
use Tests\TestCase;

class GalleryManagementTest extends TestCase
{
    use InteractsWithRoles, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRoles();
    }

    #[Test]
    public function gallery_screens_render_for_content_editor_and_are_forbidden_for_sales(): void
    {
        $editor = $this->userWithRole(Role::CONTENT_EDITOR);
        $gallery = Gallery::factory()->create(['title' => 'Fasilitas Produksi']);
        GalleryItem::factory()->create(['gallery_id' => $gallery->id]);

        $this->actingAs($editor);
        $this->get(route('admin.galleries.index'))->assertOk()->assertSee('Fasilitas Produksi')->assertSee('1 gambar');
        $this->get(route('admin.galleries.create'))->assertOk();
        $this->get(route('admin.galleries.edit', $gallery))->assertOk()->assertSee('Fasilitas Produksi');

        $this->actingAs($this->userWithRole(Role::SALES))->get(route('admin.galleries.index'))->assertForbidden();
    }

    #[Test]
    public function a_gallery_is_created_with_cover_ordered_items_and_audit(): void
    {
        $editor = $this->userWithRole(Role::CONTENT_EDITOR);
        [$cover, $first, $second] = Media::factory()->count(3)->create()->all();

        Livewire::actingAs($editor)->test(Form::class)
            ->set('title', 'Pameran 2026')
            ->assertSet('slug', 'pameran-2026')
            ->call('openMediaPicker', 'cover_media_id')->call('pickMedia', $cover->id)
            ->call('openMediaPicker', 'gallery')->call('pickMedia', $first->id)
            ->call('openMediaPicker', 'gallery')->call('pickMedia', $second->id)
            ->call('openMediaPicker', 'gallery')->call('pickMedia', $first->id)
            ->assertCount('items', 2)
            ->call('moveItem', 1, 'up')
            ->set('items.0.caption', 'Booth')
            ->set('items.1.alt_text', 'Mesin di booth')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('admin.galleries.index'));

        $gallery = Gallery::query()->where('slug', 'pameran-2026')->sole();
        $this->assertSame($cover->id, $gallery->cover_media_id);
        $this->assertSame(PublicationStatus::Draft, $gallery->status);

        $items = $gallery->items()->get();
        $this->assertSame([$second->id, $first->id], $items->pluck('media_id')->all());
        $this->assertSame([0, 1], $items->pluck('sort_order')->all());
        $this->assertSame(['Booth', null], $items->pluck('caption')->all());
        $this->assertSame([null, 'Mesin di booth'], $items->pluck('alt_text')->all());
        $this->assertSame(2, ActivityLog::query()->where('action', 'galleries.created')->sole()->properties['items']);
    }

    #[Test]
    public function editing_syncs_items_in_place_and_unchanged_saves_are_not_logged(): void
    {
        $editor = $this->userWithRole(Role::CONTENT_EDITOR);
        $gallery = Gallery::factory()->create();
        $kept = GalleryItem::factory()->create(['gallery_id' => $gallery->id, 'sort_order' => 0]);
        $removed = GalleryItem::factory()->create(['gallery_id' => $gallery->id, 'sort_order' => 1]);

        Livewire::actingAs($editor)->test(Form::class, ['gallery' => $gallery])->call('save')->assertHasNoErrors();
        $this->assertDatabaseMissing('activity_logs', ['action' => 'galleries.updated']);

        Livewire::actingAs($editor)->test(Form::class, ['gallery' => $gallery])
            ->call('removeItem', 1)
            ->set('items.0.caption', 'Baru')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame([$kept->id], $gallery->items()->pluck('id')->all());
        $this->assertSame('Baru', $kept->fresh()->caption);
        $this->assertDatabaseMissing('gallery_items', ['id' => $removed->id]);
        $this->assertSame(['items'], ActivityLog::query()->where('action', 'galleries.updated')->sole()->properties['fields']);
    }

    #[Test]
    public function publishing_requires_galleries_publish_and_schedules_in_business_time(): void
    {
        $editor = $this->userWithRole(Role::CONTENT_EDITOR);
        $gallery = Gallery::factory()->create();

        Livewire::actingAs($editor)->test(Form::class, ['gallery' => $gallery])
            ->set('status', 'published')->set('published_at', '2099-03-01T10:00')
            ->call('save')->assertHasNoErrors();

        $this->assertSame('2099-03-01 03:00:00', $gallery->fresh()->published_at->format('Y-m-d H:i:s'));
        $this->assertSame(0, Gallery::query()->published()->count());
        $this->assertDatabaseHas('activity_logs', ['action' => 'galleries.status_changed', 'subject_id' => $gallery->id]);

        Role::query()->where('slug', Role::CONTENT_EDITOR)->first()->permissions()
            ->detach(Permission::query()->where('slug', 'galleries.publish')->value('id'));
        $editor->forgetResolvedPermissions();

        Livewire::actingAs($editor)->test(Form::class)
            ->set('title', 'Langsung Terbit')->set('status', 'published')
            ->call('save')->assertForbidden();
        $this->assertSame(1, Gallery::query()->count());
    }

    #[Test]
    public function slugs_stay_reserved_and_items_cannot_be_tampered_with(): void
    {
        $editor = $this->userWithRole(Role::CONTENT_EDITOR);
        Gallery::factory()->create(['slug' => 'kunjungan'])->delete();
        $media = Media::factory()->create();

        Livewire::actingAs($editor)->test(Form::class)
            ->set('title', 'Kunjungan')
            ->set('items', [
                ['media_id' => $media->id, 'caption' => '', 'alt_text' => ''],
                ['media_id' => $media->id, 'caption' => '', 'alt_text' => ''],
                ['media_id' => 999999, 'caption' => '', 'alt_text' => ''],
            ])
            ->call('save')
            ->assertHasErrors(['slug' => 'unique', 'items.0.media_id' => 'distinct', 'items.2.media_id' => 'exists']);

        Livewire::actingAs($editor)->test(Form::class)->call('clearMedia', 'gallery')->assertForbidden();
        Livewire::actingAs($editor)->test(Form::class)->call('openMediaPicker', 'seo_og_image_id')->assertForbidden();

        $this->assertSame(1, Gallery::withTrashed()->count());
    }

    #[Test]
    public function seo_is_saved_for_marketing(): void
    {
        $gallery = Gallery::factory()->create();

        Livewire::actingAs($this->userWithRole(Role::MARKETING))->test(Form::class, ['gallery' => $gallery])
            ->set('seo_meta_description', 'Foto fasilitas')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('Foto fasilitas', SeoMetadata::query()->where('seoable_type', 'gallery')->value('meta_description'));
    }

    #[Test]
    public function galleries_are_soft_deleted_restored_and_filtered(): void
    {
        $editor = $this->userWithRole(Role::CONTENT_EDITOR);
        $gallery = Gallery::factory()->create(['title' => 'Ruang Produksi']);
        Gallery::factory()->published()->create(['title' => 'Acara Tahunan']);

        $index = Livewire::actingAs($editor)->test(Index::class);
        $index->set('status', 'published')->assertSee('Acara Tahunan')->assertDontSee('Ruang Produksi');
        $index->set('status', '')->set('search', 'ruang')->assertSee('Ruang Produksi')->assertDontSee('Acara Tahunan');

        $index->call('delete', $gallery->id);
        $this->assertSoftDeleted($gallery);
        $this->actingAs($editor)->get(route('admin.galleries.edit', $gallery->id))->assertNotFound();

        $index->set('search', '')->set('status', 'trashed')->assertSee('Ruang Produksi')->call('restore', $gallery->id);
        $this->assertNotSoftDeleted($gallery);
        $this->assertDatabaseHas('activity_logs', ['action' => 'galleries.deleted', 'subject_id' => $gallery->id]);
        $this->assertDatabaseHas('activity_logs', ['action' => 'galleries.restored', 'subject_id' => $gallery->id]);
    }
}
