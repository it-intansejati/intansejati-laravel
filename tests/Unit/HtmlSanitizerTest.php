<?php

namespace Tests\Unit;

use App\Support\HtmlSanitizer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class HtmlSanitizerTest extends TestCase
{
    /**
     * @return array<string, array{0: string}>
     */
    public static function maliciousInputs(): array
    {
        return [
            'script tag' => ['<p>ok</p><script>alert(1)</script>'],
            'event handler' => ['<p onclick="alert(1)">ok</p>'],
            'javascript href' => ['<a href="javascript:alert(1)">x</a>'],
            'obfuscated javascript href' => ['<a href=" JaVa&#x09;ScRiPt:alert(1)">x</a>'],
            'data href' => ['<a href="data:text/html;base64,PHNjcmlwdD5hbGVydCgxKTwvc2NyaXB0Pg==">x</a>'],
            'vbscript href' => ['<a href="vbscript:msgbox(1)">x</a>'],
            'img onerror' => ['<img src=x onerror=alert(1)>'],
            'svg onload' => ['<svg onload=alert(1)><circle/></svg>'],
            'iframe' => ['<iframe src="https://evil.test"></iframe>'],
            'style attribute' => ['<p style="background:url(javascript:alert(1))">x</p>'],
            'style tag' => ['<style>body{display:none}</style><p>x</p>'],
            'nested unknown wrapper' => ['<div><span onmouseover="alert(1)"><script>alert(1)</script>teks</span></div>'],
            'form' => ['<form action="https://evil.test"><input name="p"></form>'],
            'protocol-relative href' => ['<a href="//evil.test">x</a>'],
            'html comment' => ['<!-- <script>alert(1)</script> --><p>x</p>'],
            'meta refresh' => ['<meta http-equiv="refresh" content="0;url=https://evil.test">'],
        ];
    }

    #[Test]
    #[DataProvider('maliciousInputs')]
    public function it_removes_executable_content(string $input): void
    {
        $output = (string) HtmlSanitizer::clean($input);

        foreach (['<script', 'onclick', 'onerror', 'onload', 'onmouseover', 'javascript:', 'vbscript:', 'data:', '<iframe', 'style', '<svg', '<form', '<input', '<!--', '//evil', '<meta', '<img'] as $needle) {
            $this->assertStringNotContainsStringIgnoringCase($needle, $output, "Found [{$needle}] in: {$output}");
        }
    }

    #[Test]
    public function it_keeps_allowed_formatting_and_safe_links(): void
    {
        $input = '<h2>Judul</h2><p>Teks <strong>tebal</strong> dan <em>miring</em>.</p>'
            .'<ul><li>Satu</li></ul><p><a href="https://intansejati.co.id/produk" title="Produk">Produk</a> '
            .'<a href="/kontak">Kontak</a> <a href="mailto:info@example.test">Email</a> <a href="#bagian">Lompat</a></p>';

        $this->assertSame($input, HtmlSanitizer::clean($input));
    }

    #[Test]
    public function it_unwraps_unknown_tags_but_keeps_their_text(): void
    {
        $this->assertSame('<p>Halo dunia</p>', HtmlSanitizer::clean('<div><p><span class="x">Halo</span> dunia</p></div>'));
    }

    #[Test]
    public function it_keeps_utf8_text_and_returns_null_for_empty_input(): void
    {
        $this->assertSame('<p>Kualitas — “terbaik” é</p>', HtmlSanitizer::clean('<p>Kualitas — “terbaik” é</p>'));
        $this->assertNull(HtmlSanitizer::clean('   '));
        $this->assertNull(HtmlSanitizer::clean('<script>x</script>'));
    }
}
