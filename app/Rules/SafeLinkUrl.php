<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Accepts a site-relative path ("/tentang-kami", "/produk?x=1", "#bagian") or an absolute http(s) URL.
 * Rejects javascript:, data:, protocol-relative "//host" and anything else.
 */
class SafeLinkUrl implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! self::isSafe($value)) {
            $fail('Tautan harus diawali "/" (halaman di situs ini) atau berupa alamat http:// / https:// yang valid.');
        }
    }

    public static function isSafe(string $value): bool
    {
        $value = trim($value);

        if ($value === '' || preg_match('/[\x00-\x20\x7f]/', $value) === 1) {
            return false;
        }

        if (str_starts_with($value, '#')) {
            return strlen($value) > 1;
        }

        if (str_starts_with($value, '/')) {
            return ! str_starts_with($value, '//') && ! str_contains($value, '\\');
        }

        if (filter_var($value, FILTER_VALIDATE_URL) === false) {
            return false;
        }

        return in_array(strtolower((string) parse_url($value, PHP_URL_SCHEME)), ['http', 'https'], true);
    }
}
