<?php

namespace Tests\Feature\Admin;

use App\Livewire\Admin\Media\Index;
use App\Models\ActivityLog;
use App\Models\Media;
use App\Models\Page;
use App\Models\Permission;
use App\Models\ProductImage;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\InteractsWithRoles;
use Tests\TestCase;

/**
 * GD is not installed locally, so test images are built from real minimal image bytes
 * instead of UploadedFile::fake()->image().
 */
class MediaLibraryTest extends TestCase
{
    use InteractsWithRoles, RefreshDatabase;

    /** 1×1 transparent PNG. */
    private const PNG_BASE64 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==';

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRoles();
        Storage::fake('public');
    }

    private function png(string $name = 'foto.png'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, base64_decode(self::PNG_BASE64));
    }

    #[Test]
    public function the_library_page_requires_media_view(): void
    {
        $this->actingAs($this->userWithRole(Role::CONTENT_EDITOR))->get(route('admin.media.index'))->assertOk()->assertSee('Unggah gambar');
        $this->actingAs($this->userWithRole(Role::SALES))->get(route('admin.media.index'))->assertForbidden();
    }

    #[Test]
    public function a_valid_image_is_stored_with_a_random_name_and_metadata(): void
    {
        $editor = $this->userWithRole(Role::CONTENT_EDITOR);

        Livewire::actingAs($editor)->test(Index::class)
            ->set('uploads', [$this->png('../../Logo Pabrik.png')])
            ->call('saveUploads')
            ->assertHasNoErrors()
            ->assertSet('errorMessage', null);

        $media = Media::query()->sole();
        $this->assertSame('Logo Pabrik.png', $media->original_name);
        $this->assertMatchesRegularExpression('/^[a-z0-9]{40}\.png$/', $media->stored_name);
        $this->assertStringStartsWith('media/'.now()->format('Y/m').'/', $media->path);
        $this->assertSame('image/png', $media->mime_type);
        $this->assertSame([1, 1], [$media->width, $media->height]);
        $this->assertSame(hash('sha256', base64_decode(self::PNG_BASE64)), $media->checksum);
        $this->assertSame($editor->id, $media->uploaded_by);
        Storage::disk('public')->assertExists($media->path);
        $this->assertDatabaseHas('activity_logs', ['action' => 'media.uploaded', 'subject_id' => $media->id]);
    }

    #[Test]
    public function files_that_are_not_real_images_are_rejected_even_with_an_image_extension(): void
    {
        $editor = $this->userWithRole(Role::CONTENT_EDITOR);
        $fake = UploadedFile::fake()->createWithContent('malware.png', '<?php echo "x"; ?>');
        $svg = UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');

        // SVG is refused by the validation rules.
        Livewire::actingAs($editor)->test(Index::class)
            ->set('uploads', [$svg])
            ->call('saveUploads')
            ->assertHasErrors(['uploads.0']);

        // A PHP payload named .png: in tests the fake MIME type follows the extension, so this proves the
        // second layer (content inspection with getimagesize in MediaLibrary) rejects it.
        Livewire::actingAs($editor)->test(Index::class)
            ->set('uploads', [$fake])
            ->call('saveUploads')
            ->assertSet('errorMessage', fn (?string $message): bool => str_contains((string) $message, 'bukan gambar JPG, PNG, atau WebP'));

        $this->assertDatabaseCount('media', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    #[Test]
    public function files_over_five_megabytes_are_rejected(): void
    {
        $editor = $this->userWithRole(Role::CONTENT_EDITOR);
        $large = UploadedFile::fake()->createWithContent('besar.png', base64_decode(self::PNG_BASE64))->size(5121);

        Livewire::actingAs($editor)->test(Index::class)
            ->set('uploads', [$large])
            ->call('saveUploads')
            ->assertHasErrors(['uploads.0' => 'max']);
    }

    #[Test]
    public function users_without_media_upload_cannot_upload(): void
    {
        $viewer = $this->userWithRole(Role::VIEWER);
        $viewer->roles()->first()->permissions()->attach(Permission::query()->where('slug', 'media.view')->value('id'));
        $viewer->forgetResolvedPermissions();

        Livewire::actingAs($viewer)->test(Index::class)
            ->set('uploads', [$this->png()])
            ->call('saveUploads')
            ->assertForbidden();
    }

    #[Test]
    public function alt_text_and_caption_can_be_edited(): void
    {
        $editor = $this->userWithRole(Role::CONTENT_EDITOR);
        $media = Media::factory()->create(['alt_text' => null]);

        Livewire::actingAs($editor)->test(Index::class)
            ->call('edit', $media->id)
            ->set('alt_text', 'Mesin produksi di lantai pabrik')
            ->set('caption', 'Area produksi')
            ->call('saveDetails')
            ->assertHasNoErrors();

        $this->assertSame('Mesin produksi di lantai pabrik', $media->fresh()->alt_text);
        $this->assertDatabaseHas('activity_logs', ['action' => 'media.updated', 'subject_id' => $media->id]);
    }

    #[Test]
    public function media_in_use_cannot_be_deleted_and_the_usage_is_explained(): void
    {
        $marketing = $this->userWithRole(Role::MARKETING);
        $image = ProductImage::factory()->create();
        $cover = Media::factory()->create();
        Page::factory()->create(['featured_media_id' => $cover->id]);

        Livewire::actingAs($marketing)->test(Index::class)
            ->call('delete', $image->media_id)
            ->assertSet('errorMessage', fn (string $message): bool => str_contains($message, 'Gambar produk (1)'))
            ->call('delete', $cover->id)
            ->assertSet('errorMessage', fn (string $message): bool => str_contains($message, 'Gambar utama halaman (1)'));

        $this->assertDatabaseHas('media', ['id' => $image->media_id]);
        $this->assertDatabaseHas('media', ['id' => $cover->id]);
    }

    #[Test]
    public function unused_media_is_deleted_together_with_its_file(): void
    {
        $marketing = $this->userWithRole(Role::MARKETING);
        $media = Media::factory()->create(['path' => 'media/2026/11/unused.png']);
        Storage::disk('public')->put($media->path, 'x');

        Livewire::actingAs($marketing)->test(Index::class)
            ->call('delete', $media->id)
            ->assertSet('notice', 'Media dihapus.');

        $this->assertDatabaseMissing('media', ['id' => $media->id]);
        Storage::disk('public')->assertMissing($media->path);
        $this->assertDatabaseHas('activity_logs', ['action' => 'media.deleted', 'subject_id' => $media->id]);
    }

    #[Test]
    public function content_editor_cannot_delete_media(): void
    {
        $media = Media::factory()->create();

        Livewire::actingAs($this->userWithRole(Role::CONTENT_EDITOR))->test(Index::class)
            ->call('delete', $media->id)
            ->assertForbidden();
    }

    #[Test]
    public function the_list_can_be_searched(): void
    {
        $editor = $this->userWithRole(Role::CONTENT_EDITOR);
        Media::factory()->create(['original_name' => 'mesin-cnc.jpg']);
        Media::factory()->create(['original_name' => 'kantor.jpg']);

        Livewire::actingAs($editor)->test(Index::class)
            ->set('search', 'cnc')
            ->assertSee('mesin-cnc.jpg')
            ->assertDontSee('kantor.jpg');
    }

    #[Test]
    public function orphan_pruning_is_a_dry_run_unless_forced(): void
    {
        $disk = Storage::disk('public');
        $known = Media::factory()->create(['path' => 'media/2026/01/known.png']);
        $disk->put($known->path, 'x');
        $disk->put('media/2026/01/orphan.png', 'x');
        touch($disk->path('media/2026/01/orphan.png'), now()->subDays(2)->getTimestamp());
        touch($disk->path($known->path), now()->subDays(2)->getTimestamp());

        $this->artisan('app:prune-orphan-media')->expectsOutputToContain('--force')->assertSuccessful();
        $disk->assertExists('media/2026/01/orphan.png');

        $this->artisan('app:prune-orphan-media', ['--force' => true])->assertSuccessful();
        $disk->assertMissing('media/2026/01/orphan.png');
        $disk->assertExists($known->path);
        $this->assertSame(1, ActivityLog::query()->where('action', 'media.orphans_pruned')->count());
    }

    #[Test]
    public function public_media_urls_follow_the_host_the_visitor_uses(): void
    {
        $media = Media::factory()->create(['disk' => 'public', 'path' => 'media/2026/11/foto.png']);

        foreach (['http://localhost:8000', 'http://127.0.0.1:8000', 'http://192.168.1.57:8000'] as $origin) {
            URL::useOrigin($origin);

            $this->assertSame($origin.'/storage/media/2026/11/foto.png', $media->publicUrl());
        }
    }
}
