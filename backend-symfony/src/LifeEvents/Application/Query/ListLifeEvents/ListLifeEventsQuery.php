<?php

declare(strict_types=1);

namespace App\LifeEvents\Application\Query\ListLifeEvents;

final readonly class ListLifeEventsQuery
{
    public function __construct(public ?string $typeCode = null, public ?string $status = null, public int $limit = 25, public int $offset = 0)
    {
    }
}
