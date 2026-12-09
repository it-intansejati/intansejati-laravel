<?php

namespace App\Support;

use Illuminate\Support\Facades\RateLimiter;

/**
 * Server-side spam checks for public forms (08 §Proteksi spam): honeypot, minimum fill time, and
 * hourly rate limits per IP hash and per email. CAPTCHA needs an external service (owner decision).
 */
final class SpamGuard
{
    /**
     * Returns an error message to show, or null when the submission may proceed.
     */
    public static function check(string $form, string $honeypot, int $startedAt, ?string $ipHash, string $email): ?string
    {
        if ($honeypot !== '' || now()->timestamp - $startedAt < (int) config('rfq.spam.minimum_seconds', 3)) {
            return 'Permintaan tidak dapat diproses. Silakan muat ulang halaman dan coba lagi.';
        }

        foreach (self::limits($form, $ipHash, $email) as $key => $maxAttempts) {
            if (RateLimiter::tooManyAttempts($key, $maxAttempts)) {
                return 'Terlalu banyak pengiriman. Silakan coba lagi dalam satu jam.';
            }
        }

        return null;
    }

    public static function hit(string $form, ?string $ipHash, string $email): void
    {
        foreach (array_keys(self::limits($form, $ipHash, $email)) as $key) {
            RateLimiter::hit($key, 3600);
        }
    }

    /**
     * @return array<string, int>
     */
    private static function limits(string $form, ?string $ipHash, string $email): array
    {
        $limits = ["{$form}:email:".hash('sha256', mb_strtolower(trim($email))) => (int) config('rfq.spam.per_email_per_hour', 5)];
        if ($ipHash !== null) {
            $limits["{$form}:ip:".bin2hex($ipHash)] = (int) config('rfq.spam.per_ip_per_hour', 10);
        }

        return $limits;
    }
}
