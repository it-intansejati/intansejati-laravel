<?php

namespace App\Support;

use RuntimeException;

/**
 * Keyed hash of visitor IP addresses for rfqs.ip_hash / contact_messages.ip_hash (BINARY(32)).
 *
 * HMAC-SHA256 with a separate key per context (23 §4.28: "kunci HMAC terpisah dari RFQ"). Keys are derived from
 * APP_KEY with HKDF, so no extra secret has to be stored; the raw IP is never persisted.
 */
final class IpHasher
{
    public const CONTEXT_RFQ = 'rfq';

    public const CONTEXT_CONTACT = 'contact';

    public static function hash(?string $ip, string $context): ?string
    {
        if ($ip === null || filter_var($ip, FILTER_VALIDATE_IP) === false) {
            return null;
        }

        return hash_hmac('sha256', $ip, self::key($context), true);
    }

    private static function key(string $context): string
    {
        $appKey = (string) config('app.key');
        if ($appKey === '') {
            throw new RuntimeException('APP_KEY is required to hash visitor IP addresses.');
        }

        $material = str_starts_with($appKey, 'base64:') ? base64_decode(substr($appKey, 7), true) : $appKey;

        return hash_hkdf('sha256', (string) $material, 32, 'intansejati:ip-hash:'.$context);
    }
}
