<?php

declare(strict_types=1);

namespace App\LifeEvents\Application\Query\ListPersonLifeEvents;

final readonly class ListPersonLifeEventsQuery
{
    public function __construct(public string $personId)
    {
    }
}
