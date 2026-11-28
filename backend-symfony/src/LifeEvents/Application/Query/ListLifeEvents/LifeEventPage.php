<?php

declare(strict_types=1);

namespace App\LifeEvents\Application\Query\ListLifeEvents;

use App\LifeEvents\Application\Contract\LifeEventView;

final readonly class LifeEventPage
{
    /** @param list<LifeEventView> $items */
    public function __construct(public array $items, public int $total)
    {
    }
}
