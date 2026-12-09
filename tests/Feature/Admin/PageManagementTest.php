<?php

namespace Tests\Feature\Admin;

use App\Enums\PublicationStatus;
use App\Livewire\Admin\Pages\Form;
use App\Livewire\Admin\Pages\Index;
use App\Models\Media;
use App\Models\Page;
use App\Models\Permission;
use App\Models\Role;
use App\Models\SeoMetadata;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\InteractsWithRoles;
use Tests\TestCase;

class PageManagementTest extends TestCase
{
    use InteractsWithRoles, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRoles();
    }

    #[Test]
    public function pages_screens_render_for_content_editor_and_are_forbidden_for_sales(): void
    {
        $editor = $this->userWithRole(Role::CONTENT_EDITOR);
        $page = Page::factory()->create(['title' => 'Tentang Kami']);

        $this->actingAs($editor);
        $this->get(route('admin.pages.index'))->assertOk()->assertSee('Tentang Kami');
        $this->get(route('admin.pages.create'))->assertOk();
        $this->get(route('admin.pages.edit', $page))->assertOk()->assertSee('SEO');

        $this->actingAs($this->userWithRole(Role::SALES))->get(route('admin.pages.index'))->assertForbidden();
    }

    #[Test]
    public function a_page_is_created_with_generated_slug_sanitised_body_and_audit(): void
    {
        $editor = $this->userWithRole(Role::CONTENT_EDITOR);
        $media = Media::factory()->create();

        Livewire::actingAs($editor)->test(Form::class)
            ->set('title', 'Tentang Kami')
            ->assertSet('slug', 'tentang-kami')
            ->set('body', '<p onclick="x()">Profil <script>alert(1)</script>perusahaan</p>')
            ->call('openMediaPicker', 'featured_media_id')
            ->call('pickMedia', $media->id)
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('admin.pages.index'));

        $page = Page::query()->where('slug', 'tentang-kami')->sole();
        $this->assertSame('<p>Profil perusahaan</p>', $page->body);
        $this->assertSame(PublicationStatus::Draft, $page->status);
        $this->assertSame($media->id, $page->featured_media_id);
        $this->assertSame($editor->id, $page->created_by);
        $this->assertDatabaseHas('activity_logs', ['action' => 'pages.created', 'subject_type' => 'page', 'subject_id' => $page->id]);
    }

    #[Test]
    public function slugs_must_be_valid_unique_including_deleted_pages_and_not_reserved(): void
    {
        $editor = $this->userWithRole(Role::CONTENT_EDITOR);
        Page::factory()->create(['slug' => 'karier'])->delete();

        $form = Livewire::actingAs($editor)->test(Form::class)->set('title', 'Halaman');

        $form->set('slug', 'Bukan Slug!')->call('save')->assertHasErrors(['slug' => 'regex']);
        $form->set('slug', 'karier')->call('save')->assertHasErrors(['slug' => 'unique']);
        $form->set('slug', 'produk')->call('save')->assertHasErrors(['slug' => 'not_in']);
        $form->set('slug', 'admin')->call('save')->assertHasErrors(['slug' => 'not_in']);
    }

    #[Test]
    public function publishing_sets_the_time_and_scheduled_time_is_stored_in_utc(): void
    {
        Carbon::setTestNow('2026-11-25 03:00:00');
        $editor = $this->userWithRole(Role::CONTENT_EDITOR);

        Livewire::actingAs($editor)->test(Form::class)
            ->set('title', 'Terbit Sekarang')
            ->set('status', 'published')
            ->call('save')
            ->assertHasNoErrors();
        $this->assertSame('2026-11-25 03:00:00', Page::query()->where('slug', 'terbit-sekarang')->sole()->published_at->format('Y-m-d H:i:s'));

        Livewire::actingAs($editor)->test(Form::class)
            ->set('title', 'Terjadwal')
            ->set('status', 'published')
            ->set('published_at', '2026-12-01T09:00')
            ->call('save')
            ->assertHasNoErrors();
        $scheduled = Page::query()->where('slug', 'terjadwal')->sole();
        $this->assertSame('2026-12-01 02:00:00', $scheduled->published_at->format('Y-m-d H:i:s'));
        $this->assertFalse(Page::query()->published()->whereKey($scheduled->id)->exists());

        Carbon::setTestNow();
    }

    #[Test]
    public function changing_status_requires_pages_publish(): void
    {
        $editor = $this->userWithRole(Role::CONTENT_EDITOR);
        Role::query()->where('slug', Role::CONTENT_EDITOR)->first()->permissions()
            ->detach(Permission::query()->where('slug', 'pages.publish')->value('id'));
        $editor->forgetResolvedPermissions();

        Livewire::actingAs($editor)->test(Form::class)
            ->set('title', 'Draft Saja')
            ->call('save')
            ->assertHasNoErrors();

        $page = Page::query()->where('slug', 'draft-saja')->sole();
        Livewire::actingAs($editor)->test(Form::class, ['page' => $page])
            ->set('status', 'published')
            ->call('save')
            ->assertForbidden();

        $this->assertSame(PublicationStatus::Draft, $page->fresh()->status);
    }

    #[Test]
    public function seo_fields_are_saved_only_with_seo_update(): void
    {
        $page = Page::factory()->create();

        Livewire::actingAs($this->userWithRole(Role::CONTENT_EDITOR))->test(Form::class, ['page' => $page])
            ->set('seo_meta_title', 'Tidak boleh tersimpan')
            ->call('save')
            ->assertHasNoErrors();
        $this->assertDatabaseCount('seo_metadata', 0);

        Livewire::actingAs($this->userWithRole(Role::MARKETING))->test(Form::class, ['page' => $page])
            ->assertForbidden();

        $admin = $this->userWithRole(Role::ADMINISTRATOR);
        Livewire::actingAs($admin)->test(Form::class, ['page' => $page])
            ->set('seo_meta_title', 'Profil PT')
            ->set('seo_robots', 'noindex,follow')
            ->set('seo_canonical_url', 'javascript:alert(1)')
            ->call('save')
            ->assertHasErrors('seo_canonical_url')
            ->set('seo_canonical_url', 'https://intansejati.co.id/tentang-kami')
            ->call('save')
            ->assertHasNoErrors();

        $seo = SeoMetadata::query()->sole();
        $this->assertSame(['page', $page->id, 'Profil PT', 'noindex,follow'], [$seo->seoable_type, $seo->seoable_id, $seo->meta_title, $seo->robots]);
    }

    #[Test]
    public function the_media_picker_only_accepts_whitelisted_properties(): void
    {
        $page = Page::factory()->create();

        Livewire::actingAs($this->userWithRole(Role::CONTENT_EDITOR))->test(Form::class, ['page' => $page])
            ->call('openMediaPicker', 'seo_og_image_id')
            ->assertForbidden();

        Livewire::actingAs($this->userWithRole(Role::CONTENT_EDITOR))->test(Form::class, ['page' => $page])
            ->call('openMediaPicker', 'title')
            ->assertForbidden();
    }

    #[Test]
    public function pages_are_soft_deleted_and_restored_with_their_slug(): void
    {
        $editor = $this->userWithRole(Role::CONTENT_EDITOR);
        $page = Page::factory()->create(['slug' => 'visi-misi']);

        Livewire::actingAs($editor)->test(Index::class)->call('delete', $page->id)->assertSet('errorMessage', null);
        $this->assertSoftDeleted($page);
        $this->actingAs($editor)->get(route('admin.pages.edit', $page->id))->assertNotFound();

        Livewire::actingAs($editor)->test(Index::class)
            ->set('status', 'trashed')->assertSee('visi-misi')
            ->call('restore', $page->id);
        $this->assertNotSoftDeleted($page);
        $this->assertDatabaseHas('activity_logs', ['action' => 'pages.restored', 'subject_id' => $page->id]);
    }

    #[Test]
    public function the_list_can_be_searched_and_filtered_by_status(): void
    {
        $editor = $this->userWithRole(Role::CONTENT_EDITOR);
        Page::factory()->create(['title' => 'Sejarah Perusahaan']);
        Page::factory()->published()->create(['title' => 'Kebijakan Mutu']);

        Livewire::actingAs($editor)->test(Index::class)
            ->set('search', 'sejarah')->assertSee('Sejarah Perusahaan')->assertDontSee('Kebijakan Mutu')
            ->set('search', '')->set('status', 'published')->assertSee('Kebijakan Mutu')->assertDontSee('Sejarah Perusahaan');
    }

    #[Test]
    public function editing_records_changed_fields_and_status_transition(): void
    {
        $page = Page::factory()->create(['title' => 'Lama']);

        Livewire::actingAs($this->userWithRole(Role::CONTENT_EDITOR))->test(Form::class, ['page' => $page])
            ->set('title', 'Baru')
            ->set('status', 'archived')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame($page->slug, $page->fresh()->slug, 'Slug must not change automatically when editing');
        $this->assertDatabaseHas('activity_logs', ['action' => 'pages.status_changed', 'subject_id' => $page->id]);
        $this->assertDatabaseHas('activity_logs', ['action' => 'pages.updated', 'subject_id' => $page->id]);
    }
}
