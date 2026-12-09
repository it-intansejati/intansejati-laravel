<?php

namespace Tests\Feature\Admin;

use App\Exceptions\MediaRuleViolation;
use App\Livewire\Admin\HomePartners\Index;
use App\Models\ActivityLog;
use App\Models\Media;
use App\Models\Role;
use App\Models\Setting;
use App\Services\HomePartners;
use App\Services\MediaLibrary;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\InteractsWithRoles;
use Tests\TestCase;

class HomePartnersTest extends TestCase
{
    use InteractsWithRoles, RefreshDatabase;

    /** 1×1 transparent PNG (GD is not installed locally). */
    private const PNG_BASE64 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==';

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRoles();
        Storage::fake('public');
    }

    #[Test]
    public function the_section_stays_hidden_until_logos_are_added(): void
    {
        $this->get(route('home'))->assertOk()->assertDontSee('id="partner-kami"', false);
    }

    #[Test]
    public function the_menu_and_page_are_available_to_content_editors_only(): void
    {
        $editor = $this->userWithRole(Role::CONTENT_EDITOR);

        $this->actingAs($editor)->get(route('admin.home-partners.index'))->assertOk()->assertSee('Partner Kami');
        $this->actingAs($editor)->get(route('admin.dashboard'))->assertSee(route('admin.home-partners.index'));

        $this->actingAs($this->userWithRole(Role::VIEWER))->get(route('admin.home-partners.index'))->assertForbidden();
        $this->actingAs($this->userWithRole(Role::SALES))->get(route('admin.home-partners.index'))->assertForbidden();
    }

    #[Test]
    public function an_editor_can_add_reorder_and_remove_logos(): void
    {
        [$first, $second, $third] = Media::factory()->count(3)->create()->all();

        Livewire::actingAs($this->userWithRole(Role::CONTENT_EDITOR))->test(Index::class)
            ->assertSet('heading', 'Partner Kami')
            ->set('subheading', 'Mitra yang bekerja sama dengan kami.')
            ->call('addLogo')->set('logos.0.media_id', $first->id)->set('logos.0.name', 'Mitra Satu')
            ->call('addLogo')->set('logos.1.media_id', $second->id)
            ->call('addLogo')->set('logos.2.media_id', $third->id)
            ->call('removeLogo', 1)
            ->call('moveLogo', 1, 'up')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('notice', 'Partner Kami disimpan dan langsung tampil di beranda.');

        $content = app(HomePartners::class)->content();
        $this->assertSame([$third->id, $first->id], array_column($content['logos'], 'media_id'));
        $this->assertSame(1, ActivityLog::query()->where('action', 'home_partners.updated')->count());

        $this->get(route('home'))
            ->assertSee('id="partner-kami"', false)
            ->assertSee('Mitra yang bekerja sama dengan kami.')
            ->assertSee('alt="Mitra Satu"', false)
            ->assertSee($third->publicUrl(), false)
            ->assertDontSee($second->publicUrl(), false);
    }

    #[Test]
    public function saving_without_changes_does_not_write_twice(): void
    {
        Livewire::actingAs($this->userWithRole(Role::CONTENT_EDITOR))->test(Index::class)
            ->call('save')->call('save')
            ->assertSet('notice', 'Tidak ada perubahan.');

        $this->assertSame(1, ActivityLog::query()->where('action', 'home_partners.updated')->count());
    }

    #[Test]
    public function every_logo_field_needs_an_image_and_a_heading_is_required(): void
    {
        Livewire::actingAs($this->userWithRole(Role::CONTENT_EDITOR))->test(Index::class)
            ->set('heading', '')
            ->call('addLogo')
            ->call('addLogo')->set('logos.1.media_id', 999999)
            ->call('save')
            ->assertHasErrors(['heading', 'logos.0.media_id', 'logos.1.media_id']);

        $this->assertFalse(Setting::query()->where('key_name', HomePartners::SETTING_KEY)->exists());
    }

    #[Test]
    public function an_uploaded_logo_goes_to_the_media_library_and_is_protected_while_in_use(): void
    {
        $image = UploadedFile::fake()->createWithContent('mitra.png', base64_decode(self::PNG_BASE64));

        Livewire::actingAs($this->userWithRole(Role::CONTENT_EDITOR))->test(Index::class)
            ->call('addLogo')
            ->set('logoUploads.0', $image)
            ->assertHasNoErrors()
            ->call('save')
            ->assertHasNoErrors();

        $media = Media::query()->sole();
        Storage::disk('public')->assertExists($media->path);
        $this->get(route('home'))->assertSee($media->publicUrl(), false);

        $this->assertSame(['Logo Partner beranda' => 1], app(MediaLibrary::class)->usages($media));
        $this->expectException(MediaRuleViolation::class);
        app(MediaLibrary::class)->delete($media);
    }

    #[Test]
    public function an_existing_media_item_can_be_picked_for_a_logo(): void
    {
        $media = Media::factory()->create();

        Livewire::actingAs($this->userWithRole(Role::CONTENT_EDITOR))->test(Index::class)
            ->call('addLogo')
            ->call('openLogoPicker', 0)
            ->assertSet('pickingMediaFor', 'logo')
            ->call('pickMedia', $media->id)
            ->assertSet('logos.0.media_id', $media->id);
    }
}
