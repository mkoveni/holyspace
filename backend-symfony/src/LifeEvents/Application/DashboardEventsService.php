<?php

declare(strict_types=1);

namespace App\LifeEvents\Application;

use App\LifeEvents\Application\Contract\DashboardEvents;
use App\LifeEvents\Application\Contract\DashboardEventsSummary;
use App\Shared\Application\ChurchCalendar;

/** Today's observances and how many fall in the seven days after today, in church time. */
final readonly class DashboardEventsService implements DashboardEvents
{
    private const int AHEAD_DAYS = 7;

    public function __construct(private LifeEventAccess $access, private Occurrences $occurrences, private ChurchCalendar $calendar)
    {
    }

    public function summary(): DashboardEventsSummary
    {
        $this->access->read();
        $today = $this->calendar->today();
        $restricted = $this->access->canReadNotes();
        $tomorrow = $today->plusDays(1);
        $end = $today->plusDays(self::AHEAD_DAYS);

        return new DashboardEventsSummary(
            $this->occurrences->in(Period::day($today), $today, null, $restricted),
            count($this->occurrences->in(Period::between($tomorrow, $end), $today, null, $restricted)),
            self::AHEAD_DAYS,
        );
    }
}
