<?php

declare(strict_types=1);

namespace App\LifeEvents\Application\Query\ListPersonLifeEvents;

use App\LifeEvents\Application\Contract\LifeEventReader;
use App\LifeEvents\Application\Contract\LifeEventView;
use App\LifeEvents\Application\LifeEventAccess;
use App\LifeEvents\Application\ViewBuilder;

final readonly class ListPersonLifeEventsHandler
{
    public function __construct(private LifeEventAccess $access, private LifeEventReader $events, private ViewBuilder $views)
    {
    }

    /** @return list<LifeEventView> */
    public function handle(ListPersonLifeEventsQuery $q): array
    {
        $this->access->read();

        return $this->views->build($this->events->forPerson($q->personId, $this->access->canReadNotes()));
    }
}
