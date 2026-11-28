<?php

declare(strict_types=1);

namespace App\LifeEvents\Domain;

/**
 * The calendar day of a life event: a month and day, and a year only when it is known.
 * Recurring entries never need the year; February 29 is valid and falls on February 28 in common years.
 */
final readonly class EventDate
{
    private const array DAYS_IN_MONTH = [1 => 31, 2 => 29, 3 => 31, 4 => 30, 5 => 31, 6 => 30, 7 => 31, 8 => 31, 9 => 30, 10 => 31, 11 => 30, 12 => 31];

    private function __construct(public int $month, public int $day, public ?int $year)
    {
    }

    public static function of(int $month, int $day, ?int $year = null): self
    {
        if ($month < 1 || $month > 12 || $day < 1 || $day > self::DAYS_IN_MONTH[$month]) {
            throw LifeEventException::invalid('That month and day do not exist.');
        }
        if (null !== $year) {
            if ($year < 1800 || $year > 2200) {
                throw LifeEventException::invalid('The year must be between 1800 and 2200.');
            }
            if (!checkdate($month, $day, $year)) {
                throw LifeEventException::invalid('That date does not exist in the given year.');
            }
        }

        return new self($month, $day, $year);
    }

    /** Parses YYYY-MM-DD, or --MM-DD when the year is unknown. */
    public static function parse(string $value): self
    {
        if (1 === preg_match('/\A(\d{4})-(\d{2})-(\d{2})\z/', $value, $m)) {
            return self::of((int) $m[2], (int) $m[3], (int) $m[1]);
        }
        if (1 === preg_match('/\A--(\d{2})-(\d{2})\z/', $value, $m)) {
            return self::of((int) $m[1], (int) $m[2]);
        }

        throw LifeEventException::invalid('Dates must use YYYY-MM-DD, or --MM-DD when the year is unknown.');
    }

    public function isFull(): bool
    {
        return null !== $this->year;
    }

    /** The day this event is observed in a year: a February 29 date moves to February 28 in a common year. */
    public function observedDay(int $inYear): int
    {
        return 2 === $this->month && 29 === $this->day && !checkdate(2, 29, $inYear) ? 28 : $this->day;
    }

    public function iso(): string
    {
        return null === $this->year
            ? sprintf('--%02d-%02d', $this->month, $this->day)
            : sprintf('%04d-%02d-%02d', $this->year, $this->month, $this->day);
    }

    public function equals(self $other): bool
    {
        return $this->month === $other->month && $this->day === $other->day && $this->year === $other->year;
    }
}
