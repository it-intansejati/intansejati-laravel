<?php

namespace Tests\Unit;

use App\Support\CsvExport;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class CsvExportTest extends TestCase
{
    /**
     * @return array<string, array{string, string}>
     */
    public static function cells(): array
    {
        return [
            'formula' => ['=1+1', "'=1+1"],
            'plus' => ['+62 812', "'+62 812"],
            'minus' => ['-5', "'-5"],
            'at' => ['@SUM(A1)', "'@SUM(A1)"],
            'tab' => ["\t=cmd", "'\t=cmd"],
            'carriage return' => ["\r=cmd", "'\r=cmd"],
            'plain text' => ['PT Intan', 'PT Intan'],
            'email' => ['nama@contoh.id', 'nama@contoh.id'],
            'inner equals' => ['a=b', 'a=b'],
            'empty' => ['', ''],
        ];
    }

    #[Test]
    #[DataProvider('cells')]
    public function cells_that_spreadsheets_would_evaluate_are_prefixed(string $input, string $expected): void
    {
        $this->assertSame($expected, CsvExport::safeCell($input));
    }
}
