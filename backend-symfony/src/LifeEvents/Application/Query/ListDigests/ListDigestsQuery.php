<?php

declare(strict_types=1);

namespace App\LifeEvents\Application\Query\ListDigests;

use App\Shared\Domain\CalendarDate;

/** @param ?CalendarDate $date null means the church's today */
final readonly class ListDigestsQuery
{
    public function __construct(public ?CalendarDate $date = null)
    {
    }
}
