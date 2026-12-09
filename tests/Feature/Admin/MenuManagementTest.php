<?php

namespace Tests\Feature\Admin;

use App\Livewire\Admin\Menus\Form;
use App\Livewire\Admin\Menus\Index;
use App\Livewire\Admin\Menus\Items;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\InteractsWithRoles;
use Tests\TestCase;

class MenuManagementTest extends TestCase
{
    use InteractsWithRoles, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRoles();
    }

    #[Test]
    public function menu_screens_render_for_content_editor_and_are_forbidden_for_marketing(): void
    {
        $editor = $this->userWithRole(Role::CONTENT_EDITOR);
        $menu = Menu::factory()->create(['name' => 'Header Utama']);
        MenuItem::factory()->create(['menu_id' => $menu->id, 'label' => 'Beranda']);

        $this->actingAs($editor);
        $this->get(route('admin.menus.index'))->assertOk()->assertSee('Header Utama');
        $this->get(route('admin.menus.create'))->assertOk();
        $this->get(route('admin.menus.edit', $menu))->assertOk();
        $this->get(route('admin.menus.items', $menu))->assertOk()->assertSee('Beranda');

        $this->actingAs($this->userWithRole(Role::MARKETING))->get(route('admin.menus.index'))->assertForbidden();
    }

    #[Test]
    public function a_menu_is_created_and_one_location_holds_only_one_menu(): void
    {
        $editor = $this->userWithRole(Role::CONTENT_EDITOR);

        Livewire::actingAs($editor)->test(Form::class)
            ->set('name', 'Navigasi Header')
            ->assertSet('slug', 'navigasi-header')
            ->set('location', 'header')
            ->set('status', 'active')
            ->call('save')
            ->assertHasNoErrors();

        $menu = Menu::query()->where('slug', 'navigasi-header')->sole();
        $this->assertTrue($menu->isActive());
        $this->assertDatabaseHas('activity_logs', ['action' => 'menus.created', 'subject_id' => $menu->id]);

        Livewire::actingAs($editor)->test(Form::class)
            ->set('name', 'Header Kedua')
            ->set('location', 'header')
            ->call('save')
            ->assertHasErrors(['location' => 'unique']);
    }

    #[Test]
    public function activating_a_menu_requires_menus_publish(): void
    {
        $editor = $this->userWithRole(Role::CONTENT_EDITOR);
        Role::query()->where('slug', Role::CONTENT_EDITOR)->first()->permissions()
            ->detach(Permission::query()->where('slug', 'menus.publish')->value('id'));
        $editor->forgetResolvedPermissions();
        $menu = Menu::factory()->create(['status' => 'inactive']);

        Livewire::actingAs($editor)->test(Form::class, ['menu' => $menu])
            ->set('status', 'active')
            ->call('save')
            ->assertForbidden();

        $this->assertFalse($menu->fresh()->isActive());
    }

    #[Test]
    public function items_can_point_to_a_page_a_whitelisted_route_or_a_safe_url(): void
    {
        $editor = $this->userWithRole(Role::CONTENT_EDITOR);
        $menu = Menu::factory()->create();
        $page = Page::factory()->create();

        $component = Livewire::actingAs($editor)->test(Items::class, ['menu' => $menu]);

        $component->call('create')->set('label', 'Tentang')->set('linkType', 'page')->set('page_id', $page->id)->call('save')->assertHasNoErrors();
        $component->call('create')->set('label', 'Produk')->set('linkType', 'route')->set('route_name', 'products.index')->call('save')->assertHasNoErrors();
        $component->call('create')->set('label', 'Katalog')->set('linkType', 'url')->set('url', 'https://example.com/katalog.pdf')->set('target', '_blank')->call('save')->assertHasNoErrors();

        $items = $menu->items()->get();
        $this->assertSame(['page', 'route', 'url'], $items->map->linkType()->all());
        $this->assertSame([1, 2, 3], $items->pluck('sort_order')->all());
        $this->assertNull($items[0]->url);
        $this->assertNull($items[1]->page_id);
    }

    #[Test]
    public function unsafe_urls_unknown_routes_and_deleted_pages_are_rejected(): void
    {
        $editor = $this->userWithRole(Role::CONTENT_EDITOR);
        $menu = Menu::factory()->create();
        $deletedPage = Page::factory()->create();
        $deletedPage->delete();

        Livewire::actingAs($editor)->test(Items::class, ['menu' => $menu])
            ->call('create')->set('label', 'X')
            ->set('linkType', 'url')->set('url', 'javascript:alert(1)')->call('save')->assertHasErrors('url')
            ->set('linkType', 'route')->set('route_name', 'admin.users.index')->call('save')->assertHasErrors('route_name')
            ->set('linkType', 'page')->set('page_id', $deletedPage->id)->call('save')->assertHasErrors('page_id');

        $this->assertSame(0, $menu->items()->count());
    }

    #[Test]
    public function items_are_limited_to_two_levels_and_parents_must_belong_to_the_same_menu(): void
    {
        $editor = $this->userWithRole(Role::CONTENT_EDITOR);
        $menu = Menu::factory()->create();
        $parent = MenuItem::factory()->create(['menu_id' => $menu->id]);
        $child = MenuItem::factory()->create(['menu_id' => $menu->id, 'parent_id' => $parent->id]);
        $otherMenuItem = MenuItem::factory()->create();
        $sibling = MenuItem::factory()->create(['menu_id' => $menu->id]);

        $component = Livewire::actingAs($editor)->test(Items::class, ['menu' => $menu]);

        $component->call('create')->set('label', 'Cucu')->set('linkType', 'url')->set('url', '/x')->set('parent_id', $child->id)->call('save')->assertHasErrors('parent_id');
        $component->set('parent_id', $otherMenuItem->id)->call('save')->assertHasErrors('parent_id');

        $component->call('edit', $parent->id)->set('parent_id', $sibling->id)->call('save')->assertHasErrors('parent_id');
        $this->assertNull($parent->fresh()->parent_id);
    }

    #[Test]
    public function items_can_be_reordered_and_deleting_a_parent_promotes_children(): void
    {
        $editor = $this->userWithRole(Role::CONTENT_EDITOR);
        $menu = Menu::factory()->create();
        $first = MenuItem::factory()->create(['menu_id' => $menu->id, 'sort_order' => 0, 'label' => 'Pertama']);
        $second = MenuItem::factory()->create(['menu_id' => $menu->id, 'sort_order' => 1, 'label' => 'Kedua']);
        $child = MenuItem::factory()->create(['menu_id' => $menu->id, 'parent_id' => $first->id]);

        $component = Livewire::actingAs($editor)->test(Items::class, ['menu' => $menu]);
        $component->call('move', $second->id, 'up');
        $this->assertSame(['Kedua', 'Pertama'], $menu->rootItems()->pluck('label')->all());

        $component->call('delete', $first->id)->assertSet('notice', 'Item "Pertama" dihapus; 1 sub-item dipindahkan ke level atas.');
        $this->assertNull($child->fresh()->parent_id);
        $this->assertDatabaseHas('activity_logs', ['action' => 'menu_items.deleted', 'subject_id' => $first->id]);
    }

    #[Test]
    public function items_of_another_menu_cannot_be_edited_through_this_menu(): void
    {
        $editor = $this->userWithRole(Role::CONTENT_EDITOR);
        $menu = Menu::factory()->create();
        $foreign = MenuItem::factory()->create();

        Livewire::actingAs($editor)->test(Items::class, ['menu' => $menu])
            ->call('delete', $foreign->id)
            ->assertNotFound();

        $this->assertDatabaseHas('menu_items', ['id' => $foreign->id]);
    }

    #[Test]
    public function viewers_with_only_menus_view_cannot_change_items(): void
    {
        $viewer = $this->userWithRole(Role::VIEWER);
        Role::query()->where('slug', Role::VIEWER)->first()->permissions()->attach(Permission::query()->where('slug', 'menus.view')->value('id'));
        $viewer->forgetResolvedPermissions();
        $menu = Menu::factory()->create();
        $item = MenuItem::factory()->create(['menu_id' => $menu->id]);

        Livewire::actingAs($viewer)->test(Items::class, ['menu' => $menu])
            ->assertSet('canEdit', false)
            ->call('delete', $item->id)
            ->assertForbidden();
    }

    #[Test]
    public function deleting_a_menu_removes_its_items(): void
    {
        $editor = $this->userWithRole(Role::CONTENT_EDITOR);
        $menu = Menu::factory()->create();
        MenuItem::factory()->count(2)->create(['menu_id' => $menu->id]);

        Livewire::actingAs($editor)->test(Index::class)->call('delete', $menu->id);

        $this->assertDatabaseMissing('menus', ['id' => $menu->id]);
        $this->assertSame(0, MenuItem::query()->where('menu_id', $menu->id)->count());
        $this->assertDatabaseHas('activity_logs', ['action' => 'menus.deleted', 'subject_id' => $menu->id]);
    }
}
