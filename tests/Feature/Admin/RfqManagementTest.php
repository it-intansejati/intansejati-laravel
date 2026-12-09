<?php

namespace Tests\Feature\Admin;

use App\Enums\AttachmentPurgeStatus;
use App\Enums\RfqStatus;
use App\Livewire\Admin\Rfqs\Index;
use App\Livewire\Admin\Rfqs\Show;
use App\Models\Permission;
use App\Models\Rfq;
use App\Models\RfqActivity;
use App\Models\RfqAttachment;
use App\Models\RfqItem;
use App\Models\Role;
use App\Services\RfqWorkflow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\InteractsWithRoles;
use Tests\TestCase;

class RfqManagementTest extends TestCase
{
    use InteractsWithRoles, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRoles();
    }

    #[Test]
    public function sales_see_only_their_assigned_rfqs_while_sales_managers_see_all(): void
    {
        $manager = $this->userWithRole(Role::SALES_MANAGER);
        $sales = $this->userWithRole(Role::SALES);
        $otherSales = $this->userWithRole(Role::SALES);
        $mine = Rfq::factory()->create(['company_name' => 'PT Milik Saya', 'assigned_user_id' => $sales->id]);
        $others = Rfq::factory()->create(['company_name' => 'PT Milik Lain', 'assigned_user_id' => $otherSales->id]);
        Rfq::factory()->create(['company_name' => 'PT Tanpa PIC']);

        $this->actingAs($manager)->get(route('admin.rfqs.index'))->assertOk()
            ->assertSee('PT Milik Saya')->assertSee('PT Milik Lain')->assertSee('PT Tanpa PIC');
        Livewire::actingAs($manager)->test(Index::class)->set('assignee', 'none')
            ->assertSee('PT Tanpa PIC')->assertDontSee('PT Milik Saya');

        $this->actingAs($sales)->get(route('admin.rfqs.index'))->assertOk()
            ->assertSee('PT Milik Saya')->assertDontSee('PT Milik Lain')->assertDontSee('PT Tanpa PIC');
        Livewire::actingAs($sales)->test(Index::class)->set('assignee', (string) $otherSales->id)
            ->assertSee('PT Milik Saya')->assertDontSee('PT Milik Lain');

        $this->actingAs($sales)->get(route('admin.rfqs.show', $mine))->assertOk()->assertSee($mine->rfq_number);
        $this->actingAs($sales)->get(route('admin.rfqs.show', $others))->assertForbidden();
        $this->actingAs($this->userWithRole(Role::CONTENT_EDITOR))->get(route('admin.rfqs.index'))->assertForbidden();
        $this->actingAs($this->userWithRole(Role::MARKETING))->get(route('admin.rfqs.show', $mine))->assertForbidden();
    }

    #[Test]
    public function status_follows_the_allowed_transitions_and_every_change_is_recorded(): void
    {
        $manager = $this->userWithRole(Role::SALES_MANAGER);
        $rfq = Rfq::factory()->create();

        $page = Livewire::actingAs($manager)->test(Show::class, ['rfq' => $rfq]);

        $page->set('targetStatus', 'quoted')->call('changeStatus')
            ->assertSet('errorMessage', 'Status tidak dapat diubah dari New ke Quoted.');
        $this->assertSame(RfqStatus::New, $rfq->fresh()->status);

        foreach (['reviewed', 'in_progress', 'quoted', 'closed'] as $status) {
            $page->set('targetStatus', $status)->set('statusNote', $status === 'quoted' ? 'Penawaran dikirim' : '')->call('changeStatus')->assertSet('errorMessage', null);
        }

        $this->assertSame(RfqStatus::Closed, $rfq->fresh()->status);
        $activities = RfqActivity::query()->where('rfq_id', $rfq->id)->where('activity_type', 'status_changed')->orderBy('id')->get();
        $this->assertSame(['new', 'reviewed', 'in_progress', 'quoted'], $activities->pluck('old_value')->all());
        $this->assertSame(['reviewed', 'in_progress', 'quoted', 'closed'], $activities->pluck('new_value')->all());
        $this->assertSame([$manager->id], $activities->pluck('user_id')->unique()->values()->all());
        $this->assertSame('Penawaran dikirim', $activities[2]->note);

        $page->set('targetStatus', 'reviewed')->call('changeStatus')
            ->assertSet('errorMessage', 'Status tidak dapat diubah dari Closed ke Reviewed.');
    }

    #[Test]
    public function rejecting_or_cancelling_requires_a_reason(): void
    {
        $manager = $this->userWithRole(Role::SALES_MANAGER);
        $rfq = Rfq::factory()->create();

        Livewire::actingAs($manager)->test(Show::class, ['rfq' => $rfq])
            ->set('targetStatus', 'rejected')->call('changeStatus')
            ->assertSet('errorMessage', 'Status Rejected memerlukan alasan.')
            ->set('statusNote', 'Di luar kapasitas produk')->call('changeStatus')
            ->assertSet('errorMessage', null);

        $this->assertSame(RfqStatus::Rejected, $rfq->fresh()->status);
        $this->assertDatabaseHas('rfq_activities', ['rfq_id' => $rfq->id, 'new_value' => 'rejected', 'note' => 'Di luar kapasitas produk']);
    }

    #[Test]
    public function sales_work_on_assigned_rfqs_but_cannot_assign_and_lose_access_when_reassigned(): void
    {
        $manager = $this->userWithRole(Role::SALES_MANAGER);
        $sales = $this->userWithRole(Role::SALES);
        $colleague = $this->userWithRole(Role::SALES);
        $rfq = Rfq::factory()->create(['assigned_user_id' => $sales->id]);

        Livewire::actingAs($sales)->test(Show::class, ['rfq' => $rfq])
            ->set('assigneeId', (string) $colleague->id)->call('assign')->assertForbidden();
        $this->assertSame($sales->id, $rfq->fresh()->assigned_user_id);

        $page = Livewire::actingAs($sales)->test(Show::class, ['rfq' => $rfq]);
        $page->set('targetStatus', 'reviewed')->call('changeStatus')->assertSet('errorMessage', null);
        $this->assertSame(RfqStatus::Reviewed, $rfq->fresh()->status);

        app(RfqWorkflow::class)->assign($rfq, $colleague, $manager);

        $page->call('changeStatus')->assertNotFound();
        $this->assertSame(RfqStatus::Reviewed, $rfq->fresh()->status);
        $this->actingAs($sales)->get(route('admin.rfqs.show', $rfq))->assertForbidden();
    }

    #[Test]
    public function the_pic_is_assigned_replaced_and_released_with_an_audit_trail(): void
    {
        $manager = $this->userWithRole(Role::SALES_MANAGER);
        $first = $this->userWithRole(Role::SALES, ['name' => 'Sales Satu']);
        $second = $this->userWithRole(Role::SALES, ['name' => 'Sales Dua']);
        $inactive = $this->userWithRole(Role::SALES, ['is_active' => false]);
        $editor = $this->userWithRole(Role::CONTENT_EDITOR);
        $rfq = Rfq::factory()->create();

        $page = Livewire::actingAs($manager)->test(Show::class, ['rfq' => $rfq])
            ->assertSee('Sales Satu')->assertDontSee($editor->name);

        $page->set('assigneeId', (string) $first->id)->call('assign')->assertSet('notice', 'PIC ditetapkan: Sales Satu.');
        $page->set('assigneeId', (string) $second->id)->call('assign');
        $page->set('assigneeId', '')->call('assign')->assertSet('notice', 'PIC dilepas.');
        $page->set('assigneeId', (string) $editor->id)->call('assign')->assertSet('errorMessage', 'PIC harus pengguna aktif dengan akses RFQ.');
        $page->set('assigneeId', (string) $inactive->id)->call('assign')->assertSet('errorMessage', 'PIC harus pengguna aktif dengan akses RFQ.');

        $this->assertNull($rfq->fresh()->assigned_user_id);
        $assignments = RfqActivity::query()->where('rfq_id', $rfq->id)->where('activity_type', 'assigned')->orderBy('id')->get();
        $this->assertSame([null, (string) $first->id, (string) $second->id], $assignments->pluck('old_value')->all());
        $this->assertSame([(string) $first->id, (string) $second->id, null], $assignments->pluck('new_value')->all());

        Livewire::actingAs($manager)->test(Show::class, ['rfq' => $rfq])->assertSee('Sales Satu → Sales Dua');
    }

    #[Test]
    public function internal_notes_are_only_visible_and_editable_with_view_internal(): void
    {
        $manager = $this->userWithRole(Role::SALES_MANAGER);
        $rfq = Rfq::factory()->create(['internal_notes' => 'Harga khusus untuk pelanggan lama']);

        $page = Livewire::actingAs($manager)->test(Show::class, ['rfq' => $rfq])
            ->assertSet('internalNotes', 'Harga khusus untuk pelanggan lama');
        $page->call('saveInternalNotes')->assertSet('notice', 'Catatan internal tidak berubah.');
        $page->set('internalNotes', 'Tunggu konfirmasi bahan')->call('saveInternalNotes')->assertSet('notice', 'Catatan internal disimpan.');

        $this->assertSame('Tunggu konfirmasi bahan', $rfq->fresh()->internal_notes);
        $noteActivity = RfqActivity::query()->where('rfq_id', $rfq->id)->where('activity_type', 'internal_note_added')->sole();
        $this->assertNull($noteActivity->note, 'The note content is not duplicated into the activity trail.');

        $sales = $this->userWithRole(Role::SALES);
        Role::query()->where('slug', Role::SALES)->first()->permissions()->detach(Permission::query()->where('slug', 'rfqs.view_internal')->value('id'));
        $sales->forgetResolvedPermissions();
        $rfq->update(['assigned_user_id' => $sales->id]);

        $this->actingAs($sales)->get(route('admin.rfqs.show', $rfq))->assertOk()->assertDontSee('Tunggu konfirmasi bahan');
        Livewire::actingAs($sales)->test(Show::class, ['rfq' => $rfq])->assertSet('internalNotes', '')
            ->set('internalNotes', 'Diubah')->call('saveInternalNotes')->assertForbidden();
        $this->assertSame('Tunggu konfirmasi bahan', $rfq->fresh()->internal_notes);
    }

    #[Test]
    public function customer_contact_is_recorded_and_needs_update_status(): void
    {
        $manager = $this->userWithRole(Role::SALES_MANAGER);
        $rfq = Rfq::factory()->create();

        Livewire::actingAs($manager)->test(Show::class, ['rfq' => $rfq])
            ->set('contactNote', 'Telepon, minta sampel')->call('recordContact')->assertSet('contactNote', '');
        $this->assertDatabaseHas('rfq_activities', ['rfq_id' => $rfq->id, 'activity_type' => 'contacted_customer', 'note' => 'Telepon, minta sampel', 'user_id' => $manager->id]);

        $sales = $this->userWithRole(Role::SALES);
        Role::query()->where('slug', Role::SALES)->first()->permissions()->detach(Permission::query()->where('slug', 'rfqs.update_status')->value('id'));
        $sales->forgetResolvedPermissions();
        $rfq->update(['assigned_user_id' => $sales->id]);

        Livewire::actingAs($sales)->test(Show::class, ['rfq' => $rfq])->call('recordContact')->assertForbidden();
        Livewire::actingAs($sales)->test(Show::class, ['rfq' => $rfq])->set('targetStatus', 'reviewed')->call('changeStatus')->assertForbidden();
    }

    #[Test]
    public function attachments_download_privately_with_permission_scope_and_audit(): void
    {
        Storage::fake(RfqAttachment::DISK);
        $manager = $this->userWithRole(Role::SALES_MANAGER);
        $rfq = Rfq::factory()->create();
        RfqItem::factory()->create(['rfq_id' => $rfq->id, 'product_name' => 'Kalender Meja']);
        $attachment = RfqAttachment::factory()->create(['rfq_id' => $rfq->id, 'original_name' => 'desain.pdf', 'disk_path' => '2026/abc.pdf']);
        Storage::disk(RfqAttachment::DISK)->put('2026/abc.pdf', '%PDF-1.4 test');

        $this->actingAs($manager)->get(route('admin.rfqs.show', $rfq))->assertOk()->assertSee('Kalender Meja')->assertSee('desain.pdf');

        $response = $this->actingAs($manager)->get(route('admin.rfqs.attachments.download', [$rfq, $attachment]));
        $response->assertOk()->assertDownload('desain.pdf');
        $this->assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));
        $this->assertSame('%PDF-1.4 test', $response->streamedContent());
        $this->assertDatabaseHas('rfq_activities', ['rfq_id' => $rfq->id, 'activity_type' => 'attachment_downloaded', 'user_id' => $manager->id, 'new_value' => (string) $attachment->id]);

        $otherRfq = Rfq::factory()->create();
        $this->actingAs($manager)->get(route('admin.rfqs.attachments.download', [$otherRfq, $attachment]))->assertNotFound();

        $sales = $this->userWithRole(Role::SALES);
        $rfq->update(['assigned_user_id' => $sales->id]);
        $this->actingAs($sales)->get(route('admin.rfqs.attachments.download', [$rfq, $attachment]))->assertForbidden();

        $attachment->update(['purge_status' => AttachmentPurgeStatus::Purged]);
        $this->actingAs($manager)->get(route('admin.rfqs.attachments.download', [$rfq, $attachment]))->assertStatus(410);

        $missing = RfqAttachment::factory()->create(['rfq_id' => $rfq->id, 'disk_path' => '2026/missing.pdf']);
        $this->actingAs($manager)->get(route('admin.rfqs.attachments.download', [$rfq, $missing]))->assertNotFound();

        auth()->logout();
        $this->get(route('admin.rfqs.attachments.download', [$rfq, $attachment]))->assertRedirect(route('admin.login'));
    }

    #[Test]
    public function export_is_scoped_formula_safe_and_recorded(): void
    {
        $manager = $this->userWithRole(Role::SALES_MANAGER);
        $first = Rfq::factory()->create(['company_name' => '=HYPERLINK("http://evil")', 'internal_notes' => 'RAHASIA']);
        $second = Rfq::factory()->create(['company_name' => 'PT Aman', 'status' => RfqStatus::Quoted]);

        $component = Livewire::actingAs($manager)->test(Index::class)->call('export');
        $component->assertFileDownloaded();
        $csv = base64_decode($component->effects['download']['content']);

        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertStringContainsString('PT Aman', $csv);
        $this->assertStringNotContainsString('RAHASIA', $csv);
        $this->assertSame(2, RfqActivity::query()->where('activity_type', 'exported')->whereIn('rfq_id', [$first->id, $second->id])->count());
        $this->assertDatabaseHas('activity_logs', ['action' => 'rfqs.exported', 'causer_id' => $manager->id]);

        $filtered = Livewire::actingAs($manager)->test(Index::class)->set('status', 'quoted')->call('export');
        $this->assertStringNotContainsString('HYPERLINK', base64_decode($filtered->effects['download']['content']));

        Livewire::actingAs($this->userWithRole(Role::SALES))->test(Index::class)->call('export')->assertForbidden();
    }
}
