<?php

namespace App\Support;

/**
 * Conservative URL normalisation used only to compute redirect hashes
 * (docs/architecture/22-schema-technical-design-correction.md §7.3).
 *
 * Performed: trim, drop fragment, lowercase scheme and host, drop default port,
 * uppercase percent-encoding hex digits, decode percent-encoded unreserved characters.
 * Not performed: path/query case changes, collapsing "//", decoding reserved characters,
 * trailing slash changes, query reordering.
 */
final class UrlNormalizer
{
    private const DEFAULT_PORTS = ['http' => '80', 'https' => '443'];

    public static function normalize(string $url): string
    {
        $url = trim($url);

        $fragmentPosition = strpos($url, '#');
        if ($fragmentPosition !== false) {
            $url = substr($url, 0, $fragmentPosition);
        }

        if (preg_match('/^([a-z][a-z0-9+.\-]*):\/\/([^\/?]*)(.*)$/is', $url, $matches) === 1) {
            $url = self::normalizeAbsolute(strtolower($matches[1]), $matches[2], $matches[3]);
        }

        return self::normalizePercentEncoding($url);
    }

    /**
     * Raw 32-byte SHA-256 of the normalised URL, stored in BINARY(32) columns.
     */
    public static function hash(string $url): string
    {
        return hash('sha256', self::normalize($url), true);
    }

    private static function normalizeAbsolute(string $scheme, string $authority, string $rest): string
    {
        $userInfo = '';
        $atPosition = strrpos($authority, '@');
        if ($atPosition !== false) {
            $userInfo = substr($authority, 0, $atPosition + 1);
            $authority = substr($authority, $atPosition + 1);
        }

        $host = $authority;
        $port = null;
        if (preg_match('/^(\[[^\]]+\]|[^:]*)(?::(\d*))?$/', $authority, $hostMatches) === 1) {
            $host = $hostMatches[1];
            $port = $hostMatches[2] ?? null;
        }

        $host = strtolower($host);
        if ($port === '' || (isset(self::DEFAULT_PORTS[$scheme]) && $port === self::DEFAULT_PORTS[$scheme])) {
            $port = null;
        }

        return $scheme.'://'.$userInfo.$host.($port !== null ? ':'.$port : '').$rest;
    }

    private static function normalizePercentEncoding(string $url): string
    {
        return (string) preg_replace_callback('/%([0-9A-Fa-f]{2})/', static function (array $matches): string {
            $character = chr((int) hexdec($matches[1]));

            if (preg_match('/^[A-Za-z0-9\-._~]$/', $character) === 1) {
                return $character;
            }

            return '%'.strtoupper($matches[1]);
        }, $url);
    }
}
