<?php

declare(strict_types=1);

namespace App\Dashboard\Application\Query\GetDashboard;

use App\Dashboard\Domain\Metric;
use App\LifeEvents\Application\Contract\DashboardEventsSummary;
use App\Shared\Domain\CalendarDate;

final readonly class DashboardView
{
    /**
     * @param list<Metric>            $metrics
     * @param ?DashboardEventsSummary $lifeEvents null when the caller may not see life events, or they could not be loaded
     */
    public function __construct(
        public string $period,
        public CalendarDate $from,
        public CalendarDate $to,
        public string $timeZone,
        public array $metrics,
        public ?DashboardEventsSummary $lifeEvents,
        public bool $lifeEventsFailed,
    ) {
    }
}
