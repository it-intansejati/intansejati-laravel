<?php

namespace Tests\Feature\Admin;

use App\Enums\RfqStatus;
use App\Livewire\Admin\ActivityLogs\Index as ActivityLogs;
use App\Livewire\Admin\Settings\Index as Settings;
use App\Models\ActivityLog;
use App\Models\Permission;
use App\Models\Rfq;
use App\Models\Role;
use App\Models\Setting;
use App\Services\ActivityLogger;
use App\Services\SiteSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\InteractsWithRoles;
use Tests\TestCase;

class SettingsActivityLogDashboardTest extends TestCase
{
    use InteractsWithRoles, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRoles();
    }

    #[Test]
    public function settings_start_empty_and_are_saved_validated_cached_and_logged(): void
    {
        $admin = $this->userWithRole(Role::ADMINISTRATOR);
        $settings = app(SiteSettings::class);

        $this->actingAs($admin)->get(route('admin.settings.index'))->assertOk()->assertSee('Nama website');
        $this->assertNull($settings->get('company_phone'));
        $this->assertFalse($settings->get('seo_allow_indexing'));

        $page = Livewire::actingAs($admin)->test(Settings::class);
        $page->set('values.company_email', 'bukan-email')
            ->set('values.social_instagram', 'javascript:alert(1)')
            ->set('values.notify_rfq_emails', 'a@contoh.id, salah')
            ->call('save')
            ->assertHasErrors(['values.company_email', 'values.social_instagram', 'values.notify_rfq_emails']);
        $this->assertSame(0, Setting::query()->count());

        $page->set('values.company_email', 'info@contoh.id')
            ->set('values.social_instagram', 'https://instagram.com/contoh')
            ->set('values.notify_rfq_emails', 'a@contoh.id;  b@contoh.id')
            ->set('values.seo_allow_indexing', true)
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('notice', 'Pengaturan disimpan (4 nilai).');

        $this->assertSame('info@contoh.id', $settings->get('company_email'));
        $this->assertSame('a@contoh.id, b@contoh.id', $settings->get('notify_rfq_emails'));
        $this->assertTrue($settings->get('seo_allow_indexing'));
        $this->assertArrayNotHasKey('notify_rfq_emails', $settings->publicValues());
        $this->assertSame('info@contoh.id', $settings->publicValues()['company_email']);

        $row = Setting::query()->where('key_name', 'company_email')->sole();
        $this->assertSame('company', $row->group_name);
        $this->assertTrue($row->is_public);
        $this->assertSame($admin->id, $row->updated_by);
        $this->assertEqualsCanonicalizing(
            ['company_email', 'social_instagram', 'notify_rfq_emails', 'seo_allow_indexing'],
            ActivityLog::query()->where('action', 'settings.updated')->sole()->properties['keys'],
        );

        $page->call('save')->assertSet('notice', 'Tidak ada perubahan.');
        $page->set('values.unknown_key', 'x')->call('save');
        $this->assertDatabaseMissing('settings', ['key_name' => 'unknown_key']);
    }

    #[Test]
    public function settings_need_view_to_open_and_manage_to_save(): void
    {
        $viewer = $this->userWithRole(Role::VIEWER);
        $this->actingAs($viewer)->get(route('admin.settings.index'))->assertForbidden();

        Role::query()->where('slug', Role::VIEWER)->first()->permissions()->attach(Permission::query()->where('slug', 'settings.view')->value('id'));
        $viewer->forgetResolvedPermissions();

        Livewire::actingAs($viewer)->test(Settings::class)
            ->assertSet('canManage', false)
            ->set('values.site_name', 'Diubah')
            ->call('save')
            ->assertForbidden();
        $this->assertSame(0, Setting::query()->count());
    }

    #[Test]
    public function activity_log_is_read_only_filterable_by_module_user_and_business_date(): void
    {
        $admin = $this->userWithRole(Role::ADMINISTRATOR, ['name' => 'Admin Satu']);
        $logger = app(ActivityLogger::class);

        Carbon::setTestNow('2026-11-24 16:30:00');
        $logger->log('pages.created', null, ['status' => 'draft'], causer: $admin);
        Carbon::setTestNow('2026-11-24 17:30:00');
        $logger->log('menus.created', null, [], causer: $admin);
        $logger->log('auth.login_failed', null, []);
        Carbon::setTestNow();

        $this->actingAs($admin)->get(route('admin.activity-logs.index'))->assertOk()->assertSee('pages.created');

        $page = Livewire::actingAs($admin)->test(ActivityLogs::class);
        $page->set('module', 'pages')->assertSee('pages.created')->assertDontSee('menus.created');
        $page->set('module', '')->set('causer', 'system')->assertSee('auth.login_failed')->assertDontSee('pages.created');
        $page->set('causer', '')->set('from', '2026-11-25')->set('until', '2026-11-25')
            ->assertSee('menus.created')->assertDontSee('pages.created');

        $logId = ActivityLog::query()->where('action', 'menus.created')->value('id');
        $page->call('toggle', $logId)->assertSet('expandedId', $logId);

        foreach ([Role::CONTENT_EDITOR, Role::MARKETING, Role::SALES_MANAGER] as $role) {
            $this->actingAs($this->userWithRole($role))->get(route('admin.activity-logs.index'))->assertForbidden();
        }
    }

    #[Test]
    public function activity_log_export_is_permission_gated_and_itself_logged(): void
    {
        $admin = $this->userWithRole(Role::ADMINISTRATOR);
        app(ActivityLogger::class)->log('pages.created', null, ['note' => '=1+1'], causer: $admin);

        $component = Livewire::actingAs($admin)->test(ActivityLogs::class)->call('export');
        $component->assertFileDownloaded();
        $csv = base64_decode($component->effects['download']['content']);
        $this->assertStringContainsString('pages.created', $csv);
        $this->assertDatabaseHas('activity_logs', ['action' => 'activity_logs.exported', 'causer_id' => $admin->id]);

        $viewer = $this->userWithRole(Role::VIEWER);
        Role::query()->where('slug', Role::VIEWER)->first()->permissions()->attach(Permission::query()->where('slug', 'activity_logs.view')->value('id'));
        $viewer->forgetResolvedPermissions();
        Livewire::actingAs($viewer)->test(ActivityLogs::class)->call('export')->assertForbidden();
    }

    #[Test]
    public function dashboard_cards_link_to_modules_and_recent_rfqs_respect_the_data_scope(): void
    {
        $sales = $this->userWithRole(Role::SALES);
        Rfq::factory()->create(['company_name' => 'PT Milik Sales', 'assigned_user_id' => $sales->id]);
        Rfq::factory()->create(['company_name' => 'PT Orang Lain', 'status' => RfqStatus::Quoted]);

        $this->actingAs($sales)->get(route('admin.dashboard'))->assertOk()
            ->assertSee('PT Milik Sales')->assertDontSee('PT Orang Lain')->assertDontSee('RFQ tanpa PIC');

        $this->actingAs($this->userWithRole(Role::SALES_MANAGER))->get(route('admin.dashboard'))->assertOk()
            ->assertSee('PT Orang Lain')->assertSee('RFQ tanpa PIC')
            ->assertSee(route('admin.rfqs.index', ['assignee' => 'none']), false);

        $this->actingAs($this->userWithRole(Role::MARKETING))->get(route('admin.dashboard'))->assertOk()
            ->assertSee('Produk terbit')->assertDontSee('RFQ terbaru');
    }
}
