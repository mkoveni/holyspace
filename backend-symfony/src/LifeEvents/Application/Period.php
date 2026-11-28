<?php

declare(strict_types=1);

namespace App\LifeEvents\Application;

use App\Shared\Domain\CalendarDate;
use DateTimeImmutable;

/** A closed range of church calendar days that "this year", "this month" and "this week" resolve to. */
final readonly class Period
{
    private function __construct(public CalendarDate $from, public CalendarDate $to)
    {
    }

    public static function year(CalendarDate $today): self
    {
        return new self(CalendarDate::of($today->year(), 1, 1), CalendarDate::of($today->year(), 12, 31));
    }

    public static function month(int $year, int $month): self
    {
        return new self(CalendarDate::of($year, $month, 1), CalendarDate::of($year, $month, (int) date('t', (int) mktime(0, 0, 0, $month, 1, $year))));
    }

    /** @param int $weekStart ISO weekday the week begins on: 1 Monday to 7 Sunday */
    public static function week(CalendarDate $today, int $weekStart): self
    {
        $isoDay = (int) (new DateTimeImmutable($today->iso()))->format('N');
        $back = ($isoDay - $weekStart + 7) % 7;
        $first = (new DateTimeImmutable($today->iso()))->modify(sprintf('-%d days', $back));

        return new self(CalendarDate::parse($first->format('Y-m-d')), CalendarDate::parse($first->modify('+6 days')->format('Y-m-d')));
    }

    public static function between(CalendarDate $from, CalendarDate $to): self
    {
        return new self($from, $to);
    }

    public static function day(CalendarDate $day): self
    {
        return new self($day, $day);
    }

    public function contains(CalendarDate $day): bool
    {
        return !$day->isBefore($this->from) && !$day->isAfter($this->to);
    }

    /** @return list<int> the years this period touches (a week can span New Year) */
    public function years(): array
    {
        return range($this->from->year(), $this->to->year());
    }

    /** @return list<int> the months (1-12) this period touches */
    public function months(): array
    {
        $months = [];
        $cursor = new DateTimeImmutable($this->from->iso());
        $end = new DateTimeImmutable($this->to->iso());
        while ($cursor <= $end) {
            $months[(int) $cursor->format('n')] = true;
            $cursor = $cursor->modify('first day of next month');
        }
        $months[(int) $end->format('n')] = true;

        return array_keys($months);
    }
}
