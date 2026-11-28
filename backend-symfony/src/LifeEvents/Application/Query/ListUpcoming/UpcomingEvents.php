<?php

declare(strict_types=1);

namespace App\LifeEvents\Application\Query\ListUpcoming;

use App\LifeEvents\Application\Contract\Occurrence;
use App\Shared\Domain\CalendarDate;

/** The observances of one period, with the church-time days it was computed for. */
final readonly class UpcomingEvents
{
    /** @param list<Occurrence> $items */
    public function __construct(
        public string $scope,
        public CalendarDate $from,
        public CalendarDate $to,
        public CalendarDate $today,
        public string $timeZone,
        public array $items,
    ) {
    }
}
