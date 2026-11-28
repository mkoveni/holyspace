<?php

declare(strict_types=1);

namespace App\Dashboard\Application\Query\GetDashboard;

/** $period is week, month or year, always up to today in church time. */
final readonly class GetDashboardQuery
{
    public function __construct(public string $period = 'month')
    {
    }
}
