<?php

namespace App\Support;

/**
 * IP helpers for audit logging (docs/architecture/22-schema-technical-design-correction.md §4).
 * activity_logs stores a masked IP only: IPv4 /24, IPv6 /48. Plaintext IPs are never stored.
 */
final class IpAddress
{
    public static function mask(?string $ip): ?string
    {
        if ($ip === null || $ip === '') {
            return null;
        }

        $packed = @inet_pton($ip);
        if ($packed === false) {
            return null;
        }

        if (strlen($packed) === 16 && str_starts_with($packed, str_repeat("\0", 10)."\xff\xff")) {
            $packed = substr($packed, 12);
        }

        if (strlen($packed) === 4) {
            return (string) inet_ntop(substr($packed, 0, 3)."\0");
        }

        return (string) inet_ntop(substr($packed, 0, 6).str_repeat("\0", 10));
    }
}
