<?php

declare(strict_types=1);

namespace App\Tests\LifeEvents\Domain;

use App\LifeEvents\Domain\EventDate;
use App\LifeEvents\Domain\LifeEventException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class EventDateTest extends TestCase
{
    public function testAMonthAndDayWithoutAYearIsValid(): void
    {
        $date = EventDate::parse('--03-14');

        self::assertFalse($date->isFull());
        self::assertSame('--03-14', $date->iso());
    }

    public function testAFullDateKeepsItsYear(): void
    {
        self::assertSame('1990-07-02', EventDate::parse('1990-07-02')->iso());
    }

    public function testFebruaryTwentyNinthWithoutAYearIsAllowedAndMovesInCommonYears(): void
    {
        $date = EventDate::parse('--02-29');

        self::assertSame(29, $date->observedDay(2028));
        self::assertSame(28, $date->observedDay(2027));
    }

    /** @return iterable<string, array{string}> */
    public static function invalidDates(): iterable
    {
        yield 'no such day' => ['--04-31'];
        yield 'leap day in a common year' => ['2027-02-29'];
        yield 'free text' => ['14 March'];
        yield 'year out of range' => ['1500-01-01'];
        yield 'month 13' => ['--13-01'];
    }

    #[DataProvider('invalidDates')]
    public function testInvalidDatesAreRefused(string $value): void
    {
        $this->expectException(LifeEventException::class);
        EventDate::parse($value);
    }
}
