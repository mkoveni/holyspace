<?php

declare(strict_types=1);

namespace App\LifeEvents\Application\Query\ListTypes;

use App\LifeEvents\Application\Contract\LifeEventReader;
use App\LifeEvents\Application\Contract\TypeView;
use App\LifeEvents\Application\LifeEventAccess;

final readonly class ListTypesHandler
{
    public function __construct(private LifeEventAccess $access, private LifeEventReader $events)
    {
    }

    /** @return list<TypeView> */
    public function handle(): array
    {
        $this->access->read();

        return $this->events->types();
    }
}
