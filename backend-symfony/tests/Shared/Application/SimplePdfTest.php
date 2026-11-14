<?php

declare(strict_types=1);

namespace App\Tests\Shared\Application;

use App\Shared\Application\SimplePdf;
use PHPUnit\Framework\TestCase;

final class SimplePdfTest extends TestCase
{
    private function sample(string $text = 'Hello (world) \\ Zoë'): string
    {
        $pdf = new SimplePdf();
        $pdf->text($text, 50, 12, true);
        $pdf->down(14);
        $pdf->right('R 207.03', 545, 10);
        $pdf->rule();

        return $pdf->render();
    }

    public function testItWritesAWellFormedPdfWithAnAccurateCrossReference(): void
    {
        $bytes = $this->sample();
        self::assertStringStartsWith('%PDF-1.4', $bytes);
        self::assertStringEndsWith("%%EOF\n", $bytes);
        self::assertSame(1, preg_match('/startxref\n(\d+)\n/', $bytes, $m));
        self::assertSame('xref', substr($bytes, (int) $m[1], 4), 'startxref points at the table');
        self::assertGreaterThan(0, preg_match_all('/(\d{10}) 00000 n /', $bytes, $offsets));
        foreach ($offsets[1] as $i => $offset) {
            self::assertStringStartsWith(($i + 1).' 0 obj', substr($bytes, (int) $offset, 12), 'every entry points at its object');
        }
        self::assertSame(1, preg_match('/\/Length (\d+) >>\nstream\n/', $bytes, $len, \PREG_OFFSET_CAPTURE));
        $header = (array) $len[0];
        $start = (int) $header[1] + \strlen((string) $header[0]);
        self::assertSame('endstream', substr($bytes, $start + (int) ((array) $len[1])[0], 9), 'the stream length is exact');
    }

    public function testTheSameDocumentAlwaysProducesTheSameBytes(): void
    {
        self::assertSame(hash('sha256', $this->sample()), hash('sha256', $this->sample()));
        self::assertNotSame($this->sample('A'), $this->sample('B'));
    }

    public function testSpecialCharactersAreEscapedAndUnshowableOnesBecomeQuestionMarks(): void
    {
        $bytes = $this->sample("a(b)c\\d \u{1F600}");
        self::assertStringContainsString('(a\\(b\\)c\\\\d ?)', $bytes);
    }

    public function testLongContentStartsANewPage(): void
    {
        $pdf = new SimplePdf();
        for ($i = 0; $i < 120; ++$i) {
            $pdf->text('line '.$i, 50);
            $pdf->down(14);
        }
        self::assertGreaterThan(1, substr_count($pdf->render(), '/Type /Page '));
    }

    public function testWrapKeepsEveryLineInsideTheWidth(): void
    {
        $lines = SimplePdf::wrap(str_repeat('General admission ticket ', 8), 200, 10);
        self::assertGreaterThan(1, \count($lines));
        foreach ($lines as $line) {
            self::assertLessThanOrEqual(200, SimplePdf::width($line, 10));
        }
        self::assertSame([''], SimplePdf::wrap('', 100, 10));
    }
}
