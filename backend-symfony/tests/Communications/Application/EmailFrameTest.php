<?php

declare(strict_types=1);

namespace App\Tests\Communications\Application;

use App\Communications\Application\EmailFrame;
use App\Communications\Domain\CommunicationException;
use App\Communications\Domain\EmailBranding;
use PHPUnit\Framework\TestCase;

final class EmailFrameTest extends TestCase
{
    public function testTheHeaderShowsTheLogoNameAndTagline(): void
    {
        $html = new EmailFrame()->render(new EmailBranding('Grace Chapel', 'https://cdn.example.org/logo.png', 'Together', '#1B6B55', 'BRAND', 'Find us at 1 Main Road', 0), 'Welcome', '<h2>Hi</h2><p>Body <a href="https://example.org">link</a></p>');

        self::assertStringContainsString('<img src="https://cdn.example.org/logo.png"', $html);
        self::assertStringContainsString('Grace Chapel', $html);
        self::assertStringContainsString('Together', $html);
        self::assertStringContainsString('Find us at 1 Main Road', $html);
        self::assertStringContainsString('background-color:#1B6B55', $html);
        self::assertMatchesRegularExpression('/<p style="[^"]*font-size:16px/', $html, 'body elements carry inline styles');
        self::assertStringContainsString('<title>Welcome</title>', $html);
    }

    public function testWithoutALogoAMonogramStandsInAndTextStaysReadable(): void
    {
        $dark = new EmailFrame()->render(new EmailBranding('Zion', null, null, '#102030', 'BRAND', null), 's', '<p>x</p>');
        $light = new EmailFrame()->render(new EmailBranding('Zion', null, null, '#F5E6A8', 'BRAND', null), 's', '<p>x</p>');

        self::assertStringNotContainsString('<img', $dark);
        self::assertStringContainsString('>Z</td>', $dark);
        self::assertStringContainsString('color:#FFFFFF', $dark);
        self::assertStringContainsString('color:#14352C;">Zion', $light);
    }

    public function testTheLightHeaderUsesAnAccentRule(): void
    {
        $html = new EmailFrame()->render(new EmailBranding('Zion', null, null, '#A33B20', 'LIGHT', null), 's', '<p>x</p>');

        self::assertStringContainsString('height:4px', $html);
        self::assertStringContainsString('background-color:#FFFFFF;padding:28px 36px', $html);
    }

    public function testBrandingTextIsEscaped(): void
    {
        $html = new EmailFrame()->render(new EmailBranding('A <b>&</b> B', null, 'x"y', '#1B6B55', 'BRAND', "line1\n<script>"), 's', '<p>x</p>');

        self::assertStringNotContainsString('<script>', $html);
        self::assertStringContainsString('A &lt;b&gt;&amp;&lt;/b&gt; B', $html);
        self::assertStringContainsString('line1<br>', $html);
    }

    /** @return iterable<string, array{array<int, ?string>}> */
    public static function invalid(): iterable
    {
        yield 'no name' => [[' ', null, null, '#1B6B55', 'BRAND', null]];
        yield 'http logo' => [['A', 'http://x.org/l.png', null, '#1B6B55', 'BRAND', null]];
        yield 'javascript logo' => [['A', 'javascript:alert(1)', null, '#1B6B55', 'BRAND', null]];
        yield 'quote in logo' => [['A', 'https://x.org/l.png"onerror="x', null, '#1B6B55', 'BRAND', null]];
        yield 'bad colour' => [['A', null, null, 'green', 'BRAND', null]];
        yield 'bad style' => [['A', null, null, '#1B6B55', 'FANCY', null]];
        yield 'long tagline' => [['A', null, str_repeat('x', 121), '#1B6B55', 'BRAND', null]];
    }

    /** @param array<int, ?string> $args */
    #[\PHPUnit\Framework\Attributes\DataProvider('invalid')]
    public function testInvalidBrandingIsRefused(array $args): void
    {
        $this->expectException(CommunicationException::class);
        new EmailBranding(...$args);
    }
}
