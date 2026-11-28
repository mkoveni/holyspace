<?php

declare(strict_types=1);

namespace App\Tests\Dashboard\Application;

use App\Dashboard\Application\Window;
use App\Shared\Domain\CalendarDate;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

final class WindowTest extends TestCase
{
    public function testLabelsReadLikeADateRangeAPersonWouldWrite(): void
    {
        self::assertSame('28 Nov 2026', $this->window('2026-11-28', '2026-11-28')->label());
        self::assertSame('1 Nov to 28 Nov 2026', $this->window('2026-11-01', '2026-11-28')->label());
        self::assertSame('1 Jan to 28 Nov 2026', $this->window('2026-01-01', '2026-11-28')->label());
        self::assertSame('30 Dec 2025 to 5 Jan 2026', $this->window('2025-12-30', '2026-01-05')->label());
    }

    private function window(string $from, string $to): Window
    {
        $now = new DateTimeImmutable('2026-11-28 10:00:00 UTC');

        return new Window('x', CalendarDate::parse($from), CalendarDate::parse($to), $now, $now);
    }
}
