<?php

declare(strict_types=1);

namespace App\Shared\Application;

/**
 * A deliberately tiny PDF writer for plain documents such as invoices: A4, Helvetica and Helvetica-Bold, left or
 * right aligned text, rules and automatic pages. Output is deterministic (no dates, no random ids), so the same
 * document always yields the same bytes and a stored copy can be compared by hash.
 */
final class SimplePdf
{
    public const float WIDTH = 595.28;
    public const float HEIGHT = 841.89;
    public const int MARGIN = 50;

    /** Helvetica advance widths (1/1000 em) for ASCII 32..126. */
    private const array WIDTHS = [
        278, 278, 355, 556, 556, 889, 667, 191, 333, 333, 389, 584, 278, 333, 278, 278,
        556, 556, 556, 556, 556, 556, 556, 556, 556, 556, 278, 278, 584, 584, 584, 556,
        1015, 667, 667, 722, 722, 667, 611, 778, 722, 278, 500, 667, 556, 833, 722, 778,
        667, 778, 722, 667, 611, 722, 667, 944, 667, 667, 611, 278, 278, 278, 469, 556,
        333, 556, 556, 500, 556, 556, 278, 556, 556, 222, 222, 500, 222, 833, 556, 556,
        556, 556, 333, 500, 278, 556, 500, 722, 500, 500, 500, 334, 260, 334, 584,
    ];

    /** @var array<int, string> page content streams, indexed from 0 */
    private array $pages = [''];
    private int $page = 0;
    private float $y;

    public function __construct()
    {
        $this->y = self::HEIGHT - self::MARGIN;
    }

    /** The current vertical position, measured from the bottom of the page. */
    public function cursor(): float
    {
        return $this->y;
    }

    public function down(float $points): void
    {
        $this->y -= $points;
        if ($this->y < self::MARGIN + 20) {
            $this->pages[] = '';
            ++$this->page;
            $this->y = self::HEIGHT - self::MARGIN;
        }
    }

    public function text(string $text, float $x, float $size = 10, bool $bold = false): void
    {
        $this->put($x, $size, $bold, $text);
    }

    public function right(string $text, float $rightX, float $size = 10, bool $bold = false): void
    {
        $this->put($rightX - self::width($text, $size), $size, $bold, $text);
    }

    public function rule(float $from = self::MARGIN, float $to = self::WIDTH - self::MARGIN): void
    {
        $this->append(sprintf("0.5 w %.2F %.2F m %.2F %.2F l S\n", $from, $this->y, $to, $this->y));
    }

    /**
     * Wraps text to a width and returns the lines (never empty).
     *
     * @return list<string>
     */
    public static function wrap(string $text, float $maxWidth, float $size): array
    {
        $lines = [];
        $line = '';
        foreach (preg_split('/\s+/u', trim($text)) ?: [] as $word) {
            $try = '' === $line ? $word : $line.' '.$word;
            if ('' !== $line && self::width($try, $size) > $maxWidth) {
                $lines[] = $line;
                $line = $word;
            } else {
                $line = $try;
            }
        }
        $lines[] = $line;

        return $lines;
    }

    public static function width(string $text, float $size): float
    {
        $units = 0;
        foreach (str_split(self::encode($text)) as $char) {
            $code = \ord($char);
            $units += $code >= 32 && $code <= 126 ? self::WIDTHS[$code - 32] : 556;
        }

        return $units * $size / 1000;
    }

    public function render(): string
    {
        $objects = [];
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $kids = [];
        $number = 5;
        foreach ($this->pages as $content) {
            $page = $number++;
            $stream = $number++;
            $kids[] = $page.' 0 R';
            $objects[$page] = sprintf('<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %.2F %.2F] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents %d 0 R >>', self::WIDTH, self::HEIGHT, $stream);
            $objects[$stream] = '<< /Length '.\strlen($content)." >>\nstream\n".$content.'endstream';
        }
        $objects[2] = '<< /Type /Pages /Kids ['.implode(' ', $kids).'] /Count '.\count($kids).' >>';
        $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objects[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';
        ksort($objects);

        $out = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [];
        foreach ($objects as $id => $body) {
            $offsets[$id] = \strlen($out);
            $out .= $id." 0 obj\n".$body."\nendobj\n";
        }
        $xref = \strlen($out);
        $out .= 'xref'."\n0 ".(\count($objects) + 1)."\n0000000000 65535 f \n";
        foreach ($offsets as $offset) {
            $out .= sprintf("%010d 00000 n \n", $offset);
        }

        return $out.'trailer'."\n<< /Size ".(\count($objects) + 1).' /Root 1 0 R >>'."\nstartxref\n".$xref."\n%%EOF\n";
    }

    private function append(string $operators): void
    {
        $this->pages[$this->page] = ($this->pages[$this->page] ?? '').$operators;
    }

    private function put(float $x, float $size, bool $bold, string $text): void
    {
        $escaped = strtr(self::encode($text), ['\\' => '\\\\', '(' => '\\(', ')' => '\\)', "\r" => '', "\n" => ' ']);
        $this->append(sprintf("BT /%s %.1F Tf %.2F %.2F Td (%s) Tj ET\n", $bold ? 'F2' : 'F1', $size, $x, $this->y, $escaped));
    }

    /** WinAnsi (Windows-1252) bytes; anything it cannot show becomes a question mark. */
    private static function encode(string $text): string
    {
        $previous = mb_substitute_character();
        mb_substitute_character(0x3F);
        try {
            return mb_convert_encoding($text, 'Windows-1252', 'UTF-8');
        } finally {
            mb_substitute_character($previous);
        }
    }
}
