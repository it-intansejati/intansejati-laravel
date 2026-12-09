<?php

namespace Tests\Feature;

use App\Http\Middleware\SecurityHeaders;
use App\Livewire\Admin\Settings\Index as Settings;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Vite;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\InteractsWithRoles;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use InteractsWithRoles, RefreshDatabase;

    #[Test]
    public function every_web_response_carries_a_same_origin_content_security_policy(): void
    {
        $this->seedRoles();
        // A developer's running "npm run dev" (public/hot) disables CSP by design; the test must not depend on it.
        Vite::useHotFile(storage_path('framework/testing/vite-hot-absent'));

        foreach (['/', '/kontak', '/rfq', '/admin/login', '/tidak-ada'] as $url) {
            $csp = (string) $this->get($url)->headers->get('Content-Security-Policy');

            $this->assertSame(SecurityHeaders::CONTENT_SECURITY_POLICY, $csp, "CSP on {$url}");
        }

        $this->actingAs($this->userWithRole(Role::ADMINISTRATOR))->get(route('admin.dashboard'))
            ->assertHeader('Content-Security-Policy', SecurityHeaders::CONTENT_SECURITY_POLICY);

        foreach (["object-src 'none'", "base-uri 'self'", "form-action 'self'", "frame-ancestors 'self'", "default-src 'self'"] as $directive) {
            $this->assertStringContainsString($directive, SecurityHeaders::CONTENT_SECURITY_POLICY);
        }
        $this->assertDoesNotMatchRegularExpression('#https?://|\*#', SecurityHeaders::CONTENT_SECURITY_POLICY, 'No third-party or wildcard sources.');
    }

    #[Test]
    public function the_indonesian_validation_file_covers_every_framework_rule(): void
    {
        $english = require base_path('vendor/laravel/framework/src/Illuminate/Translation/lang/en/validation.php');
        $indonesian = require lang_path('id/validation.php');

        $this->assertSame([], array_values(array_diff(array_keys($english), array_keys($indonesian))));
        foreach ($english as $key => $message) {
            if (is_array($message) && ! in_array($key, ['custom', 'attributes'], true)) {
                $this->assertSame([], array_values(array_diff(array_keys($message), array_keys($indonesian[$key]))), "Sub-keys of {$key}");
            }
        }
    }

    #[Test]
    public function validation_messages_are_indonesian_when_the_locale_is_id(): void
    {
        App::setLocale('id');

        $errors = Validator::make(['email' => 'salah', 'title' => ''], ['email' => 'email', 'title' => 'required'])->errors();
        $this->assertSame('Email harus berupa alamat email yang valid.', $errors->first('email'));
        $this->assertSame('Judul wajib diisi.', $errors->first('title'));

        $this->seedRoles();
        Livewire::actingAs($this->userWithRole(Role::ADMINISTRATOR))->test(Settings::class)
            ->assertSet('group', 'general')
            ->set('values.company_email', 'bukan-email')
            ->call('save')
            ->assertSet('group', 'company')
            ->assertSee('Email umum harus berupa alamat email yang valid.');
    }
}
