<?php

namespace App\Livewire\Admin\Settings;

use App\Services\ActivityLogger;
use App\Services\SiteSettings;
use App\Support\SettingsCatalog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.admin')]
#[Title('Pengaturan')]
class Index extends Component
{
    #[Url(except: 'general')]
    public string $group = 'general';

    /** @var array<string, string|bool|null> */
    public array $values = [];

    public ?string $notice = null;

    public function mount(SiteSettings $settings): void
    {
        Gate::authorize('settings.view');

        if (! array_key_exists($this->group, SettingsCatalog::groups())) {
            $this->group = 'general';
        }
        $this->values = array_map(fn ($value) => is_bool($value) ? $value : (string) $value, $settings->all());
    }

    #[Computed]
    public function canManage(): bool
    {
        return (bool) Auth::user()?->can('settings.manage');
    }

    public function save(SiteSettings $settings, ActivityLogger $activityLogger): void
    {
        Gate::authorize('settings.manage');

        $keys = array_keys(SettingsCatalog::settings());
        $rules = [];
        foreach ($keys as $key) {
            $rules["values.{$key}"] = SettingsCatalog::rules($key);
        }
        try {
            $this->validate($rules, [], collect(SettingsCatalog::settings())->mapWithKeys(fn (array $definition, string $key): array => ["values.{$key}" => $definition['label']])->all());
        } catch (ValidationException $exception) {
            // Show the tab that holds the first invalid field; errors on hidden tabs would otherwise go unnoticed.
            $firstKey = substr((string) array_key_first($exception->errors()), strlen('values.'));
            $this->group = SettingsCatalog::settings()[$firstKey]['group'] ?? $this->group;

            throw $exception;
        }

        $changed = $settings->save(array_intersect_key($this->values, array_flip($keys)), Auth::id());
        if ($changed !== []) {
            $activityLogger->log('settings.updated', null, ['keys' => $changed]);
        }

        $this->values = array_map(fn ($value) => is_bool($value) ? $value : (string) $value, $settings->all());
        $this->notice = $changed === [] ? 'Tidak ada perubahan.' : 'Pengaturan disimpan ('.count($changed).' nilai).';
    }

    public function render()
    {
        return view('livewire.admin.settings.index', [
            'groups' => SettingsCatalog::groups(),
            'definitions' => array_filter(SettingsCatalog::settings(), fn (array $definition): bool => $definition['group'] === $this->group),
        ]);
    }
}
