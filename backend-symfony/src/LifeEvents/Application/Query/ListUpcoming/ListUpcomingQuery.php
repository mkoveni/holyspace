<?php

declare(strict_types=1);

namespace App\LifeEvents\Application\Query\ListUpcoming;

/** $scope is today, week, month or year; a month scope may name another year and month for calendar navigation. */
final readonly class ListUpcomingQuery
{
    public function __construct(public string $scope, public ?string $typeCode = null, public ?int $year = null, public ?int $month = null)
    {
    }
}
