<?php

namespace Tests\Unit;

use App\Support\UrlNormalizer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class UrlNormalizerTest extends TestCase
{
    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function normalisationCases(): array
    {
        return [
            'trims whitespace' => ['  /produk/a  ', '/produk/a'],
            'drops fragment' => ['/produk/a#spec', '/produk/a'],
            'keeps path case' => ['/Produk/A', '/Produk/A'],
            'keeps double slash' => ['/produk//a', '/produk//a'],
            'keeps trailing slash' => ['/produk/a/', '/produk/a/'],
            'keeps query order' => ['/cari?b=2&a=1', '/cari?b=2&a=1'],
            'lowercases scheme and host only' => ['HTTPS://WWW.Example.COM/Path', 'https://www.example.com/Path'],
            'drops default https port' => ['https://example.com:443/a', 'https://example.com/a'],
            'drops default http port' => ['http://example.com:80/a', 'http://example.com/a'],
            'keeps non default port' => ['https://example.com:8443/a', 'https://example.com:8443/a'],
            'uppercases percent hex' => ['/a%2fb', '/a%2Fb'],
            'decodes unreserved characters' => ['/%7Euser/%41bc', '/~user/Abc'],
            'keeps encoded space' => ['/a%20b', '/a%20b'],
        ];
    }

    #[Test]
    #[DataProvider('normalisationCases')]
    public function it_normalises_conservatively(string $input, string $expected): void
    {
        $this->assertSame($expected, UrlNormalizer::normalize($input));
    }

    #[Test]
    public function hash_is_raw_32_byte_sha256_of_the_normalised_url(): void
    {
        $hash = UrlNormalizer::hash('/Produk/A#x');

        $this->assertSame(32, strlen($hash));
        $this->assertSame(hash('sha256', '/Produk/A', true), $hash);
        $this->assertNotSame(UrlNormalizer::hash('/produk/a'), $hash);
    }
}
