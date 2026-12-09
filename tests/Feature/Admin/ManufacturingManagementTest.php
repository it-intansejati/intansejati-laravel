<?php

namespace Tests\Feature\Admin;

use App\Enums\PublicationStatus;
use App\Livewire\Admin\Manufacturing\Index;
use App\Livewire\Admin\Manufacturing\ItemForm;
use App\Livewire\Admin\Manufacturing\Items;
use App\Livewire\Admin\Manufacturing\SectionForm;
use App\Models\ActivityLog;
use App\Models\ManufacturingItem;
use App\Models\ManufacturingSection;
use App\Models\Media;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\InteractsWithRoles;
use Tests\TestCase;

class ManufacturingManagementTest extends TestCase
{
    use InteractsWithRoles, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRoles();
    }

    #[Test]
    public function manufacturing_screens_render_for_administrator_and_are_forbidden_for_marketing_and_content_editor(): void
    {
        $admin = $this->userWithRole(Role::ADMINISTRATOR);
        $section = ManufacturingSection::factory()->create(['title' => 'Pencetakan']);
        $item = ManufacturingItem::factory()->create(['section_id' => $section->id, 'title' => 'Mesin Offset']);

        $this->actingAs($admin);
        $this->get(route('admin.manufacturing.index'))->assertOk()->assertSee('Pencetakan');
        $this->get(route('admin.manufacturing.sections.create'))->assertOk();
        $this->get(route('admin.manufacturing.sections.edit', $section))->assertOk();
        $this->get(route('admin.manufacturing.items', $section))->assertOk()->assertSee('Mesin Offset');
        $this->get(route('admin.manufacturing.items.create', $section))->assertOk();
        $this->get(route('admin.manufacturing.items.edit', $item))->assertOk()->assertSee('Mesin Offset');

        $this->actingAs($this->userWithRole(Role::MARKETING))->get(route('admin.manufacturing.index'))->assertForbidden();
        $this->actingAs($this->userWithRole(Role::CONTENT_EDITOR))->get(route('admin.manufacturing.items', $section))->assertForbidden();
    }

    #[Test]
    public function a_section_is_created_with_generated_slug_media_and_audit(): void
    {
        $admin = $this->userWithRole(Role::ADMINISTRATOR);
        $media = Media::factory()->create();

        Livewire::actingAs($admin)->test(SectionForm::class)
            ->set('title', 'Proses Pra Cetak')
            ->assertSet('slug', 'proses-pra-cetak')
            ->set('status', 'published')
            ->set('sort_order', 1)
            ->call('openMediaPicker', 'featured_media_id')
            ->call('pickMedia', $media->id)
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('admin.manufacturing.index'));

        $section = ManufacturingSection::query()->where('slug', 'proses-pra-cetak')->sole();
        $this->assertSame(PublicationStatus::Published, $section->status);
        $this->assertSame($media->id, $section->featured_media_id);
        $this->assertDatabaseHas('activity_logs', ['action' => 'manufacturing_sections.created', 'subject_type' => 'manufacturing_section', 'subject_id' => $section->id]);
    }

    #[Test]
    public function changing_status_requires_manufacturing_publish(): void
    {
        $admin = $this->withoutPublishPermission();
        $section = ManufacturingSection::factory()->create();
        $item = ManufacturingItem::factory()->create(['section_id' => $section->id]);

        Livewire::actingAs($admin)->test(SectionForm::class, ['section' => $section])
            ->assertSet('canPublish', false)
            ->set('status', 'published')->call('save')->assertForbidden();

        Livewire::actingAs($admin)->test(ItemForm::class, ['item' => $item])
            ->set('status', 'published')->call('save')->assertForbidden();

        Livewire::actingAs($admin)->test(ItemForm::class, ['section' => $section])
            ->set('title', 'Langsung Terbit')->set('status', 'published')->call('save')->assertForbidden();

        $this->assertSame(PublicationStatus::Draft, $section->fresh()->status);
        $this->assertSame(PublicationStatus::Draft, $item->fresh()->status);
        $this->assertSame(1, ManufacturingItem::query()->count());
    }

    #[Test]
    public function a_section_with_items_cannot_be_deleted_and_an_empty_one_can_be_restored(): void
    {
        $admin = $this->userWithRole(Role::ADMINISTRATOR);
        $section = ManufacturingSection::factory()->create(['title' => 'Finishing']);
        $item = ManufacturingItem::factory()->create(['section_id' => $section->id]);

        $index = Livewire::actingAs($admin)->test(Index::class);
        $index->call('delete', $section->id)
            ->assertSet('errorMessage', 'Section "Finishing" masih memiliki 1 item. Pindahkan atau hapus item terlebih dahulu.');
        $this->assertNotSoftDeleted($section);

        $item->delete();
        $index->call('delete', $section->id);
        $this->assertSoftDeleted($section);
        $this->actingAs($admin)->get(route('admin.manufacturing.items', $section->id))->assertNotFound();
        $this->actingAs($admin)->get(route('admin.manufacturing.items.edit', $item->id))->assertNotFound();

        $index->set('trashed', true)->assertSee('Finishing')->call('restore', $section->id);
        $this->assertNotSoftDeleted($section);
        $this->assertDatabaseHas('activity_logs', ['action' => 'manufacturing_sections.deleted', 'subject_id' => $section->id]);
        $this->assertDatabaseHas('activity_logs', ['action' => 'manufacturing_sections.restored', 'subject_id' => $section->id]);
    }

    #[Test]
    public function an_item_is_created_with_sanitised_description_ordered_media_and_audit(): void
    {
        $admin = $this->userWithRole(Role::ADMINISTRATOR);
        $section = ManufacturingSection::factory()->create();
        ManufacturingItem::factory()->create(['section_id' => $section->id, 'sort_order' => 4]);
        [$first, $second] = Media::factory()->count(2)->create()->all();

        Livewire::actingAs($admin)->test(ItemForm::class, ['section' => $section])
            ->assertSet('section_id', $section->id)
            ->assertSet('sort_order', 5)
            ->set('title', 'Mesin Potong')
            ->assertSet('slug', 'mesin-potong')
            ->set('description', '<ul><li>Potong <img src=x onerror=alert(1)>presisi</li></ul>')
            ->call('openMediaPicker', 'gallery')->call('pickMedia', $first->id)
            ->call('openMediaPicker', 'gallery')->call('pickMedia', $second->id)
            ->call('openMediaPicker', 'gallery')->call('pickMedia', $second->id)
            ->assertCount('mediaRows', 2)
            ->call('moveMedia', 1, 'up')
            ->set('mediaRows.0.caption', 'Tampak samping')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('admin.manufacturing.items', $section));

        $item = ManufacturingItem::query()->where('slug', 'mesin-potong')->sole();
        $this->assertSame('<ul><li>Potong presisi</li></ul>', $item->description);
        $media = $item->media()->get();
        $this->assertSame([$second->id, $first->id], $media->pluck('id')->all());
        $this->assertSame('Tampak samping', $media[0]->pivot->caption);
        $this->assertNull($media[1]->pivot->caption);

        $log = ActivityLog::query()->where('action', 'manufacturing_items.created')->sole();
        $this->assertSame(2, $log->properties['media']);
    }

    #[Test]
    public function an_item_can_move_between_active_sections_and_media_is_synced(): void
    {
        $admin = $this->userWithRole(Role::ADMINISTRATOR);
        $section = ManufacturingSection::factory()->create();
        $target = ManufacturingSection::factory()->create();
        $deletedSection = ManufacturingSection::factory()->create();
        $deletedSection->delete();
        $item = ManufacturingItem::factory()->create(['section_id' => $section->id]);
        [$kept, $removed] = Media::factory()->count(2)->create()->all();
        $item->media()->attach([$kept->id => ['sort_order' => 0], $removed->id => ['sort_order' => 1]]);

        Livewire::actingAs($admin)->test(ItemForm::class, ['item' => $item])->call('save')->assertHasNoErrors();
        $this->assertDatabaseMissing('activity_logs', ['action' => 'manufacturing_items.updated']);

        Livewire::actingAs($admin)->test(ItemForm::class, ['item' => $item])
            ->set('section_id', $deletedSection->id)->call('save')->assertHasErrors(['section_id' => 'exists'])
            ->set('section_id', $target->id)
            ->call('removeMedia', 1)
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('admin.manufacturing.items', $target));

        $this->assertSame($target->id, $item->fresh()->section_id);
        $this->assertSame([$kept->id], $item->media()->pluck('media.id')->all());
        $log = ActivityLog::query()->where('action', 'manufacturing_items.updated')->sole();
        $this->assertSame(['section_id', 'media'], $log->properties['fields']);
    }

    #[Test]
    public function item_slugs_stay_reserved_and_media_rows_cannot_be_duplicated(): void
    {
        $admin = $this->userWithRole(Role::ADMINISTRATOR);
        $section = ManufacturingSection::factory()->create();
        ManufacturingItem::factory()->create(['section_id' => $section->id, 'slug' => 'mesin-lipat'])->delete();
        $media = Media::factory()->create();

        Livewire::actingAs($admin)->test(ItemForm::class, ['section' => $section])
            ->set('title', 'Mesin Lipat')
            ->set('mediaRows', [['media_id' => $media->id, 'caption' => ''], ['media_id' => $media->id, 'caption' => '']])
            ->call('save')
            ->assertHasErrors(['slug' => 'unique', 'mediaRows.0.media_id' => 'distinct']);

        Livewire::actingAs($admin)->test(ItemForm::class, ['section' => $section])->call('clearMedia', 'gallery')->assertForbidden();

        $this->assertSame(0, ManufacturingItem::query()->count());
    }

    #[Test]
    public function items_are_deleted_and_restored_only_within_their_section(): void
    {
        $admin = $this->userWithRole(Role::ADMINISTRATOR);
        $section = ManufacturingSection::factory()->create();
        $item = ManufacturingItem::factory()->create(['section_id' => $section->id, 'title' => 'Mesin Jilid']);
        $foreign = ManufacturingItem::factory()->create();

        Livewire::actingAs($admin)->test(Items::class, ['section' => $section])->call('delete', $foreign->id)->assertNotFound();
        $this->assertNotSoftDeleted($foreign);

        $items = Livewire::actingAs($admin)->test(Items::class, ['section' => $section]);
        $items->call('delete', $item->id);
        $this->assertSoftDeleted($item);
        $this->actingAs($admin)->get(route('admin.manufacturing.items.edit', $item->id))->assertNotFound();

        $items->set('trashed', true)->assertSee('Mesin Jilid')->call('restore', $item->id);
        $this->assertNotSoftDeleted($item);
        $this->assertDatabaseHas('activity_logs', ['action' => 'manufacturing_items.deleted', 'subject_id' => $item->id]);
        $this->assertDatabaseHas('activity_logs', ['action' => 'manufacturing_items.restored', 'subject_id' => $item->id]);
    }

    private function withoutPublishPermission(): User
    {
        $admin = $this->userWithRole(Role::ADMINISTRATOR);
        Role::query()->where('slug', Role::ADMINISTRATOR)->first()->permissions()
            ->detach(Permission::query()->where('slug', 'manufacturing.publish')->value('id'));
        $admin->forgetResolvedPermissions();

        return $admin;
    }
}
