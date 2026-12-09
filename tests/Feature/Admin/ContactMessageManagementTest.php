<?php

namespace Tests\Feature\Admin;

use App\Livewire\Admin\ContactMessages\Index;
use App\Livewire\Admin\ContactMessages\Show;
use App\Models\ActivityLog;
use App\Models\ContactMessage;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\InteractsWithRoles;
use Tests\TestCase;

class ContactMessageManagementTest extends TestCase
{
    use InteractsWithRoles, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRoles();
    }

    #[Test]
    public function inbox_renders_for_administrator_and_is_forbidden_for_other_default_roles(): void
    {
        $admin = $this->userWithRole(Role::ADMINISTRATOR);
        $message = ContactMessage::factory()->create(['subject' => 'Tanya harga cetak buku']);

        $this->actingAs($admin)->get(route('admin.contact-messages.index'))->assertOk()->assertSee('Tanya harga cetak buku');
        $this->actingAs($admin)->get(route('admin.contact-messages.show', $message))->assertOk()->assertSee($message->email);

        foreach ([Role::CONTENT_EDITOR, Role::MARKETING, Role::SALES, Role::SALES_MANAGER] as $role) {
            $this->actingAs($this->userWithRole($role))->get(route('admin.contact-messages.index'))->assertForbidden();
        }
    }

    #[Test]
    public function opening_a_new_message_marks_it_read_only_for_users_who_can_update(): void
    {
        $viewer = $this->viewerWith(['contact_messages.view']);
        $message = ContactMessage::factory()->create();

        Livewire::actingAs($viewer)->test(Show::class, ['message' => $message])->assertDontSee('Tandai');
        $this->assertSame('new', $message->fresh()->status);

        Livewire::actingAs($this->userWithRole(Role::ADMINISTRATOR))->test(Show::class, ['message' => $message]);
        $this->assertSame('read', $message->fresh()->status);

        $log = ActivityLog::query()->where('action', 'contact_messages.status_changed')->sole();
        $this->assertSame(['from' => 'new', 'to' => 'read'], $log->properties);
        $this->assertStringNotContainsString($message->email, json_encode($log->getAttributes()));
    }

    #[Test]
    public function handling_stamps_the_handler_and_leaving_handled_clears_it(): void
    {
        $admin = $this->userWithRole(Role::ADMINISTRATOR, ['name' => 'Admin Kantor']);
        $message = ContactMessage::factory()->create(['status' => 'read']);

        $page = Livewire::actingAs($admin)->test(Show::class, ['message' => $message]);
        $page->call('setStatus', 'handled')->assertSet('notice', 'Status diubah menjadi Ditangani.')->assertSee('Ditangani Admin Kantor');

        $message->refresh();
        $this->assertSame($admin->id, $message->handled_by);
        $this->assertNotNull($message->handled_at);

        $page->call('setStatus', 'spam');
        $message->refresh();
        $this->assertSame('spam', $message->status);
        $this->assertNull($message->handled_by);
        $this->assertNull($message->handled_at);

        $page->call('setStatus', 'archived')->assertStatus(422);
    }

    #[Test]
    public function viewers_without_update_or_delete_cannot_change_messages(): void
    {
        $viewer = $this->viewerWith(['contact_messages.view']);
        $message = ContactMessage::factory()->create(['status' => 'read']);

        Livewire::actingAs($viewer)->test(Show::class, ['message' => $message])->call('setStatus', 'handled')->assertForbidden();
        Livewire::actingAs($viewer)->test(Show::class, ['message' => $message])->call('delete')->assertForbidden();
        Livewire::actingAs($viewer)->test(Index::class)->call('delete', $message->id)->assertForbidden();
        Livewire::actingAs($viewer)->test(Index::class)->call('export')->assertForbidden();

        $this->assertSame('read', $message->fresh()->status);
        $this->assertNotSoftDeleted($message);
    }

    #[Test]
    public function spam_is_hidden_by_default_and_messages_are_searched_deleted_and_restored(): void
    {
        $admin = $this->userWithRole(Role::ADMINISTRATOR);
        $normal = ContactMessage::factory()->create(['subject' => 'Kerja sama distribusi']);
        ContactMessage::factory()->create(['subject' => 'Promo obat murah', 'status' => 'spam']);

        $index = Livewire::actingAs($admin)->test(Index::class)
            ->assertSee('Kerja sama distribusi')->assertDontSee('Promo obat murah')
            ->set('status', 'spam')->assertSee('Promo obat murah')->assertDontSee('Kerja sama distribusi')
            ->set('status', '')->set('search', 'distribusi')->assertSee('Kerja sama distribusi');

        $index->call('delete', $normal->id);
        $this->assertSoftDeleted($normal);
        $this->actingAs($admin)->get(route('admin.contact-messages.show', $normal->id))->assertNotFound();

        $index->set('search', '')->set('status', 'trashed')->assertSee('Kerja sama distribusi')->call('restore', $normal->id);
        $this->assertNotSoftDeleted($normal);
        $this->assertDatabaseHas('activity_logs', ['action' => 'contact_messages.deleted', 'subject_id' => $normal->id]);
        $this->assertDatabaseHas('activity_logs', ['action' => 'contact_messages.restored', 'subject_id' => $normal->id]);
    }

    #[Test]
    public function export_is_filtered_formula_safe_and_logged(): void
    {
        $admin = $this->userWithRole(Role::ADMINISTRATOR);
        ContactMessage::factory()->create(['name' => '@SUM(A1:A2)', 'message' => 'Mohon katalog']);
        ContactMessage::factory()->create(['name' => 'Pengirim Spam', 'status' => 'spam']);

        $component = Livewire::actingAs($admin)->test(Index::class)->call('export');
        $component->assertFileDownloaded();
        $csv = base64_decode($component->effects['download']['content']);

        $this->assertStringContainsString("'@SUM(A1:A2)", $csv);
        $this->assertStringContainsString('Mohon katalog', $csv);
        $this->assertStringNotContainsString('Pengirim Spam', $csv);
        $this->assertSame(1, ActivityLog::query()->where('action', 'contact_messages.exported')->sole()->properties['count']);
    }

    /**
     * @param  list<string>  $permissions
     */
    private function viewerWith(array $permissions): User
    {
        $viewer = $this->userWithRole(Role::VIEWER);
        Role::query()->where('slug', Role::VIEWER)->first()->permissions()->attach(Permission::query()->whereIn('slug', $permissions)->pluck('id'));
        $viewer->forgetResolvedPermissions();

        return $viewer;
    }
}
