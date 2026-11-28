<?php

declare(strict_types=1);

namespace App\LifeEvents\Application\Contract;

final readonly class DashboardEventsSummary
{
    /** @param list<Occurrence> $today */
    public function __construct(public array $today, public int $upcomingCount, public int $upcomingDays)
    {
    }
}
