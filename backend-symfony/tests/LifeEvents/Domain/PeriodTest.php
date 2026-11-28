<?php

declare(strict_types=1);

namespace App\Tests\LifeEvents\Domain;

use App\LifeEvents\Application\Period;
use App\Shared\Domain\CalendarDate;
use PHPUnit\Framework\TestCase;

final class PeriodTest extends TestCase
{
    public function testAWeekStartsOnTheChurchsFirstDay(): void
    {
        $wednesday = CalendarDate::parse('2026-11-11');

        $monday = Period::week($wednesday, 1);
        $sunday = Period::week($wednesday, 7);

        self::assertSame(['2026-11-09', '2026-11-15'], [$monday->from->iso(), $monday->to->iso()]);
        self::assertSame(['2026-11-08', '2026-11-14'], [$sunday->from->iso(), $sunday->to->iso()]);
    }

    public function testAWeekCanSpanNewYear(): void
    {
        $week = Period::week(CalendarDate::parse('2026-12-31'), 1);

        self::assertSame([2026, 2027], $week->years());
        self::assertSame([12, 1], $week->months());
        self::assertTrue($week->contains(CalendarDate::parse('2027-01-03')));
        self::assertFalse($week->contains(CalendarDate::parse('2027-01-04')));
    }

    public function testAMonthEndsOnItsLastDay(): void
    {
        self::assertSame('2028-02-29', Period::month(2028, 2)->to->iso());
        self::assertSame('2027-02-28', Period::month(2027, 2)->to->iso());
    }

    public function testAYearCoversAllTwelveMonths(): void
    {
        self::assertCount(12, Period::year(CalendarDate::parse('2026-06-01'))->months());
    }
}
