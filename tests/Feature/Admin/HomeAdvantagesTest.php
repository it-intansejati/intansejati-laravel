<?php

namespace Tests\Feature\Admin;

use App\Exceptions\MediaRuleViolation;
use App\Livewire\Admin\HomeAdvantages\Index;
use App\Models\ActivityLog;
use App\Models\Media;
use App\Models\Role;
use App\Models\Setting;
use App\Services\HomeAdvantages;
use App\Services\MediaLibrary;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\InteractsWithRoles;
use Tests\TestCase;

class HomeAdvantagesTest extends TestCase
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
    public function the_home_page_shows_the_default_cards_until_the_section_is_saved(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Keunggulan Layanan Produksi Cetak Kami')
            ->assertSee('SDM Profesional')
            ->assertSee('Harga Kompetitif');
    }

    #[Test]
    public function the_menu_and_page_are_available_to_content_editors_only(): void
    {
        $editor = $this->userWithRole(Role::CONTENT_EDITOR);

        $this->actingAs($editor)->get(route('admin.home-advantages.index'))->assertOk()->assertSee('Card Unggulan');
        $this->actingAs($editor)->get(route('admin.dashboard'))->assertSee(route('admin.home-advantages.index'));

        $this->actingAs($this->userWithRole(Role::VIEWER))->get(route('admin.home-advantages.index'))->assertForbidden();
        $this->actingAs($this->userWithRole(Role::SALES))->get(route('admin.home-advantages.index'))->assertForbidden();
    }

    #[Test]
    public function an_editor_can_edit_add_reorder_and_remove_cards(): void
    {
        $editor = $this->userWithRole(Role::CONTENT_EDITOR);

        Livewire::actingAs($editor)->test(Index::class)
            ->assertCount('cards', 5)
            ->set('heading', 'Kenapa Memilih Kami')
            ->set('subheading', 'Alasan singkat.')
            ->call('removeCard', 4)
            ->call('removeCard', 3)
            ->call('removeCard', 2)
            ->call('addCard')
            ->set('cards.2.title', 'Kartu Baru')
            ->set('cards.2.text', 'Isi kartu baru.')
            ->call('moveCard', 2, 'up')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('notice', 'Card Unggulan disimpan dan langsung tampil di beranda.');

        $content = app(HomeAdvantages::class)->content();
        $this->assertSame('Kenapa Memilih Kami', $content['heading']);
        $this->assertSame(['SDM Profesional', 'Kartu Baru', 'Mesin Cetak Lengkap'], array_column($content['cards'], 'title'));
        $this->assertSame(1, Setting::query()->where('key_name', HomeAdvantages::SETTING_KEY)->count());
        $this->assertSame(1, ActivityLog::query()->where('action', 'home_advantages.updated')->count());

        $this->get(route('home'))
            ->assertSee('Kenapa Memilih Kami')
            ->assertSee('Kartu Baru')
            ->assertDontSee('Harga Kompetitif');
    }

    #[Test]
    public function saving_without_changes_does_not_write_twice(): void
    {
        $editor = $this->userWithRole(Role::CONTENT_EDITOR);

        Livewire::actingAs($editor)->test(Index::class)->call('save')->call('save')->assertSet('notice', 'Tidak ada perubahan.');

        $this->assertSame(1, ActivityLog::query()->where('action', 'home_advantages.updated')->count());
    }

    #[Test]
    public function required_fields_are_validated(): void
    {
        Livewire::actingAs($this->userWithRole(Role::CONTENT_EDITOR))->test(Index::class)
            ->set('heading', '')
            ->set('cards.0.title', '')
            ->set('cards.1.text', '')
            ->set('cards.2.media_id', 999999)
            ->call('save')
            ->assertHasErrors(['heading', 'cards.0.title', 'cards.1.text', 'cards.2.media_id']);

        $this->assertFalse(Setting::query()->where('key_name', HomeAdvantages::SETTING_KEY)->exists());
    }

    #[Test]
    public function an_uploaded_card_image_goes_to_the_media_library_and_is_protected_while_in_use(): void
    {
        $editor = $this->userWithRole(Role::CONTENT_EDITOR);
        $image = UploadedFile::fake()->createWithContent('kartu.png', base64_decode(self::PNG_BASE64));

        Livewire::actingAs($editor)->test(Index::class)
            ->set('cardUploads.1', $image)
            ->assertHasNoErrors()
            ->call('save');

        $media = Media::query()->sole();
        Storage::disk('public')->assertExists($media->path);
        $this->assertSame($media->id, app(HomeAdvantages::class)->content()['cards'][1]['media_id']);
        $this->get(route('home'))->assertSee($media->publicUrl(), false);

        $this->assertSame(['Card Unggulan beranda' => 1], app(MediaLibrary::class)->usages($media));
        $this->expectException(MediaRuleViolation::class);
        app(MediaLibrary::class)->delete($media);
    }

    #[Test]
    public function an_existing_media_item_can_be_picked_for_a_card(): void
    {
        $media = Media::factory()->create();

        Livewire::actingAs($this->userWithRole(Role::CONTENT_EDITOR))->test(Index::class)
            ->call('openCardPicker', 0)
            ->assertSet('pickingMediaFor', 'card')
            ->call('pickMedia', $media->id)
            ->assertSet('cards.0.media_id', $media->id)
            ->call('clearCardImage', 0)
            ->assertSet('cards.0.media_id', null);
    }

    #[Test]
    public function the_section_is_hidden_when_all_cards_are_removed(): void
    {
        app(HomeAdvantages::class)->save(['heading' => 'Keunggulan', 'subheading' => '', 'cards' => []], null);

        $this->get(route('home'))->assertOk()->assertDontSee('id="keunggulan-layanan"', false);
    }
}
