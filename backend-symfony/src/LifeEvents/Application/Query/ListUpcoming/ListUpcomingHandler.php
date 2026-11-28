<?php

declare(strict_types=1);

namespace App\LifeEvents\Application\Query\ListUpcoming;

use App\LifeEvents\Application\Contract\SettingsReader;
use App\LifeEvents\Application\LifeEventAccess;
use App\LifeEvents\Application\Occurrences;
use App\LifeEvents\Application\Period;
use App\LifeEvents\Domain\LifeEventException;
use App\Shared\Application\ChurchCalendar;
use App\Shared\Domain\CalendarDate;

/** "Today", "this week" and "this year" all come from the church's time zone, never the server's or the browser's. */
final readonly class ListUpcomingHandler
{
    public function __construct(
        private LifeEventAccess $access,
        private Occurrences $occurrences,
        private ChurchCalendar $calendar,
        private SettingsReader $settings,
    ) {
    }

    public function handle(ListUpcomingQuery $q): UpcomingEvents
    {
        $this->access->read();
        $today = $this->calendar->today();
        $period = match ($q->scope) {
            'today' => Period::day($today),
            'week' => Period::week($today, $this->settings->weekStart()),
            'month' => Period::month($q->year ?? $today->year(), $q->month ?? $today->month()),
            'year' => Period::year(null === $q->year ? $today : CalendarDate::of($q->year, 1, 1)),
            default => throw LifeEventException::invalid('Scope must be today, week, month or year.'),
        };
        $items = $this->occurrences->in($period, $today, $q->typeCode, $this->access->canReadNotes());

        return new UpcomingEvents($q->scope, $period->from, $period->to, $today, $this->calendar->timeZone(), $items);
    }
}
