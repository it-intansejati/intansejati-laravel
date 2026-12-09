<?php

namespace App\Services;

use App\Models\Setting;
use App\Support\SettingsCatalog;
use Illuminate\Support\Facades\Cache;

/**
 * Read access to settings for the application (cached), plus the write path used by the admin form.
 */
class SiteSettings
{
    private const CACHE_KEY = 'site_settings.all';

    /** @var array<string, string|bool|null>|null Memoised for the lifetime of this (request-scoped) instance. */
    private ?array $resolved = null;

    /**
     * @return array<string, string|bool|null> every catalogued key, empty when not set
     */
    public function all(): array
    {
        return $this->resolved ??= $this->load();
    }

    /**
     * @return array<string, string|bool|null>
     */
    private function load(): array
    {
        $stored = Cache::rememberForever(self::CACHE_KEY, fn (): array => Setting::query()
            ->get(['key_name', 'value', 'value_type'])
            ->mapWithKeys(fn (Setting $setting): array => [$setting->key_name => $this->cast($setting->value, $setting->value_type)])
            ->all());

        $values = [];
        foreach (SettingsCatalog::settings() as $key => $definition) {
            $values[$key] = $stored[$key] ?? ($definition['input'] === 'bool' ? false : null);
        }

        return $values;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->all()[$key] ?? $default;
    }

    /**
     * Only settings marked public; safe to expose to views of the public site.
     *
     * @return array<string, string|bool|null>
     */
    public function publicValues(): array
    {
        $public = array_filter(SettingsCatalog::settings(), fn (array $definition): bool => $definition['public']);

        return array_intersect_key($this->all(), $public);
    }

    /**
     * Saves changed values and returns the keys that changed. $userId is null for system imports.
     *
     * @param  array<string, mixed>  $values
     * @return list<string>
     */
    public function save(array $values, ?int $userId): array
    {
        $catalog = SettingsCatalog::settings();
        $current = $this->all();
        $changed = [];

        foreach ($values as $key => $value) {
            if (! isset($catalog[$key])) {
                continue;
            }

            $definition = $catalog[$key];
            $normalised = $definition['input'] === 'bool' ? (bool) $value : $this->normaliseText($definition['input'], $value);
            if ($normalised === $current[$key]) {
                continue;
            }

            Setting::query()->updateOrCreate(['key_name' => $key], [
                'value' => is_bool($normalised) ? ($normalised ? '1' : '0') : $normalised,
                'value_type' => $definition['input'] === 'bool' ? 'bool' : 'string',
                'group_name' => $definition['group'],
                'description' => $definition['label'],
                'is_public' => $definition['public'],
                'updated_by' => $userId,
            ]);
            $changed[] = $key;
        }

        if ($changed !== []) {
            Cache::forget(self::CACHE_KEY);
            $this->resolved = null;
        }

        return $changed;
    }

    private function normaliseText(string $input, mixed $value): ?string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }

        return $input === 'email_list' ? implode(', ', SettingsCatalog::splitEmails($value)) : $value;
    }

    private function cast(?string $value, string $type): string|bool|null
    {
        return $type === 'bool' ? $value === '1' : $value;
    }
}
