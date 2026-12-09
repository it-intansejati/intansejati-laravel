<?php

namespace Tests\Feature\Admin;

use App\Livewire\Admin\Pages\Form as PageForm;
use App\Livewire\Admin\Redirects\Index as Redirects;
use App\Livewire\Admin\Seo\Index as Seo;
use App\Models\ActivityLog;
use App\Models\Media;
use App\Models\Page;
use App\Models\Permission;
use App\Models\Product;
use App\Models\Redirect;
use App\Models\Role;
use App\Models\SeoMetadata;
use App\Support\UrlNormalizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\InteractsWithRoles;
use Tests\TestCase;

class SeoAndRedirectManagementTest extends TestCase
{
    use InteractsWithRoles, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRoles();
    }

    #[Test]
    public function seo_overview_renders_for_marketing_and_is_forbidden_without_seo_view(): void
    {
        $marketing = $this->userWithRole(Role::MARKETING);
        Page::factory()->create(['title' => 'Tentang Kami']);
        Product::factory()->create(['name' => 'Kalender Dinding']);

        $this->actingAs($marketing)->get(route('admin.seo.index'))->assertOk()->assertSee('Tentang Kami')->assertSee('Meta title belum diisi');
        Livewire::actingAs($marketing)->test(Seo::class)->set('type', 'product')->assertSee('Kalender Dinding')->assertDontSee('Tentang Kami');

        $this->actingAs($this->userWithRole(Role::CONTENT_EDITOR))->get(route('admin.seo.index'))->assertForbidden();
    }

    #[Test]
    public function marketing_can_fill_seo_for_content_it_cannot_edit_otherwise(): void
    {
        $marketing = $this->userWithRole(Role::MARKETING);
        $page = Page::factory()->create(['title' => 'Tentang Kami']);
        $complete = Page::factory()->create(['title' => 'Sudah Lengkap']);
        SeoMetadata::factory()->create(['seoable_type' => 'page', 'seoable_id' => $complete->id, 'meta_title' => 'A', 'meta_description' => 'B']);
        $image = Media::factory()->create();
        $this->assertFalse($marketing->can('update', $page), 'Marketing has no pages.* permission.');

        $component = Livewire::actingAs($marketing)->test(Seo::class)
            ->set('missingOnly', true)->assertSee('Tentang Kami')->assertDontSee('Sudah Lengkap');

        $component->call('edit', $page->id)
            ->set('seo_meta_title', 'Profil PT Intan Sejati')
            ->set('seo_meta_description', 'Deskripsi singkat')
            ->set('seo_og_title', 'Judul untuk media sosial')
            ->set('seo_og_description', 'Deskripsi untuk media sosial')
            ->set('seo_robots', 'noindex,follow')
            ->call('openMediaPicker', 'seo_og_image_id')->call('pickMedia', $image->id)
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('editingId', null);

        $seo = SeoMetadata::query()->where('seoable_type', 'page')->where('seoable_id', $page->id)->sole();
        $this->assertSame('Judul untuk media sosial', $seo->og_title);
        $this->assertSame('Deskripsi untuk media sosial', $seo->og_description);
        $this->assertSame('noindex,follow', $seo->robots);
        $this->assertSame($image->id, $seo->og_image_id);
        $this->assertDatabaseHas('activity_logs', ['action' => 'seo.updated', 'subject_type' => 'page', 'subject_id' => $page->id]);

        $component->call('edit', $page->id)->assertSet('seo_og_title', 'Judul untuk media sosial')
            ->set('seo_canonical_url', 'javascript:alert(1)')->call('save')->assertHasErrors('seo_canonical_url');
    }

    #[Test]
    public function seo_view_only_users_cannot_edit_and_content_forms_save_open_graph_fields(): void
    {
        $viewer = $this->userWithRole(Role::VIEWER);
        Role::query()->where('slug', Role::VIEWER)->first()->permissions()->attach(Permission::query()->where('slug', 'seo.view')->value('id'));
        $viewer->forgetResolvedPermissions();
        $page = Page::factory()->create();

        Livewire::actingAs($viewer)->test(Seo::class)->assertDontSee('Ubah SEO')->call('edit', $page->id)->assertForbidden();

        Livewire::actingAs($this->userWithRole(Role::ADMINISTRATOR))->test(PageForm::class, ['page' => $page])
            ->set('seo_og_title', 'OG dari form halaman')
            ->call('save')
            ->assertHasNoErrors();
        $this->assertSame('OG dari form halaman', SeoMetadata::query()->where('seoable_id', $page->id)->value('og_title'));
    }

    #[Test]
    public function redirects_are_created_with_hash_and_duplicates_are_detected_on_the_normalised_url(): void
    {
        $admin = $this->userWithRole(Role::ADMINISTRATOR);

        $this->actingAs($admin)->get(route('admin.redirects.index'))->assertOk();

        $page = Livewire::actingAs($admin)->test(Redirects::class);
        $page->call('create')->set('old_url', ' /buku-majalah/ ')->set('new_url', '/produk/buku')->call('save')->assertHasNoErrors();

        $redirect = Redirect::query()->sole();
        $this->assertSame('/buku-majalah/', $redirect->old_url);
        $this->assertSame(UrlNormalizer::hash('/buku-majalah/'), $redirect->old_url_hash);
        $this->assertSame('GET', $redirect->method);
        $this->assertDatabaseHas('activity_logs', ['action' => 'redirects.created', 'subject_id' => $redirect->id]);

        $page->call('create')->set('old_url', '/buku%2Dmajalah/')->set('new_url', '/x')->call('save')
            ->assertHasErrors('old_url');
        $page->set('old_url', '/Buku-Majalah/')->call('save')->assertHasNoErrors();

        $this->assertSame(2, Redirect::query()->count(), 'Paths are case-sensitive; percent-encoded unreserved characters are not.');
    }

    #[Test]
    public function unsafe_or_looping_redirects_are_rejected_and_410_has_no_target(): void
    {
        $admin = $this->userWithRole(Role::ADMINISTRATOR);
        $page = Livewire::actingAs($admin)->test(Redirects::class)->call('create');

        foreach (['buku', '//evil.example/x', 'https://example.com/a', '/admin/users', '/livewire/update', '/', '/a#b', '/a b'] as $oldUrl) {
            $page->set('old_url', $oldUrl)->set('new_url', '/tujuan')->call('save')->assertHasErrors('old_url');
        }
        foreach (['javascript:alert(1)', '//evil.example', '/lama/', '#atas'] as $newUrl) {
            $page->set('old_url', '/lama/')->set('new_url', $newUrl)->call('save')->assertHasErrors('new_url');
        }
        $page->set('old_url', '/lama/')->set('new_url', '')->call('save')->assertHasErrors(['new_url' => 'required']);
        $this->assertSame(0, Redirect::query()->count());

        $page->set('status_code', 410)->set('new_url', '/diabaikan')->call('save')->assertHasNoErrors();
        $gone = Redirect::query()->sole();
        $this->assertSame(410, $gone->status_code);
        $this->assertNull($gone->new_url);
    }

    #[Test]
    public function a_hash_collision_is_refused_instead_of_overwriting(): void
    {
        $admin = $this->userWithRole(Role::ADMINISTRATOR);
        $existing = Redirect::factory()->create(['old_url' => '/asli', 'new_url' => '/tujuan']);
        DB::table('redirects')->where('id', $existing->id)->update(['old_url' => '/lain']);

        Livewire::actingAs($admin)->test(Redirects::class)
            ->call('create')->set('old_url', '/asli')->set('new_url', '/baru')->call('save')
            ->assertHasErrors('old_url');

        $this->assertSame(1, Redirect::query()->count());
        $this->assertSame('/tujuan', $existing->fresh()->new_url);
    }

    #[Test]
    public function redirects_are_edited_toggled_and_deleted_with_audit_and_need_redirect_permissions(): void
    {
        $admin = $this->userWithRole(Role::ADMINISTRATOR);
        $redirect = Redirect::factory()->create(['old_url' => '/kontak-kami/', 'new_url' => '/kontak']);

        $page = Livewire::actingAs($admin)->test(Redirects::class);
        $page->call('edit', $redirect->id)->assertSet('old_url', '/kontak-kami/')->set('status_code', 302)->call('save')->assertHasNoErrors();
        $this->assertSame(302, $redirect->fresh()->status_code);
        $this->assertSame(['status_code'], ActivityLog::query()->where('action', 'redirects.updated')->sole()->properties['fields']);

        $page->call('toggleActive', $redirect->id)->assertSet('notice', 'Redirect dinonaktifkan.');
        $this->assertFalse($redirect->fresh()->is_active);
        $page->set('filter', 'inactive')->assertSee('/kontak-kami/');

        $page->call('delete', $redirect->id);
        $this->assertDatabaseMissing('redirects', ['id' => $redirect->id]);
        $this->assertDatabaseHas('activity_logs', ['action' => 'redirects.deleted', 'subject_id' => $redirect->id]);

        $this->actingAs($this->userWithRole(Role::MARKETING))->get(route('admin.redirects.index'))->assertForbidden();
    }
}
