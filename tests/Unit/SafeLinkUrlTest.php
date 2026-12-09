<?php

namespace Tests\Unit;

use App\Rules\SafeLinkUrl;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class SafeLinkUrlTest extends TestCase
{
    /**
     * @return array<string, array{0: string, 1: bool}>
     */
    public static function cases(): array
    {
        return [
            'relative path' => ['/tentang-kami', true],
            'relative with query' => ['/produk?kategori=a', true],
            'anchor' => ['#kontak', true],
            'https' => ['https://www.example.com/a', true],
            'http' => ['http://example.com', true],
            'javascript' => ['javascript:alert(1)', false],
            'javascript uppercase' => ['JAVASCRIPT:alert(1)', false],
            'data' => ['data:text/html,<b>x</b>', false],
            'protocol relative' => ['//evil.test/x', false],
            'backslash trick' => ['/\\evil.test', false],
            'ftp' => ['ftp://example.com/file', false],
            'mailto not allowed in menus' => ['mailto:a@b.test', false],
            'bare word' => ['tentang-kami', false],
            'empty anchor' => ['#', false],
            'whitespace inside' => ['/a b', false],
            'tab injection' => ["java\tscript:alert(1)", false],
        ];
    }

    #[Test]
    #[DataProvider('cases')]
    public function it_accepts_only_safe_links(string $value, bool $expected): void
    {
        $this->assertSame($expected, SafeLinkUrl::isSafe($value));
    }
}
