<?php

declare(strict_types=1);

namespace App\Dashboard\Application;

use App\Shared\Domain\CalendarDate;
use DateTimeImmutable;

/** The reporting period of the dashboard, from its first church day to today, with the instants that bound it. */
final readonly class Window
{
    public function __construct(
        public string $key,
        public CalendarDate $from,
        public CalendarDate $to,
        public DateTimeImmutable $start,
        public DateTimeImmutable $end,
    ) {
    }

    public function label(): string
    {
        $months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
        $day = static fn (CalendarDate $d, bool $year): string => $d->dayOfMonth().' '.$months[$d->month() - 1].($year ? ' '.$d->year() : '');
        if ($this->from->equals($this->to)) {
            return $day($this->from, true);
        }
        if ($this->from->year() === $this->to->year()) {
            return $day($this->from, false).' to '.$day($this->to, true);
        }

        return $day($this->from, true).' to '.$day($this->to, true);
    }
}
