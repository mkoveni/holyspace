<?php

declare(strict_types=1);

namespace App\LifeEvents\Application\Contract;

/** What the home dashboard shows of life events. Checks life_events.read itself and honours private-note visibility. */
interface DashboardEvents
{
    public function summary(): DashboardEventsSummary;
}
