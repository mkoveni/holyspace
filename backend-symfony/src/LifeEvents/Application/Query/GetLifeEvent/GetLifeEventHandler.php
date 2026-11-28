<?php

declare(strict_types=1);

namespace App\LifeEvents\Application\Query\GetLifeEvent;

use App\LifeEvents\Application\Contract\LifeEventReader;
use App\LifeEvents\Application\Contract\LifeEventView;
use App\LifeEvents\Application\LifeEventAccess;
use App\LifeEvents\Application\ViewBuilder;
use App\LifeEvents\Domain\LifeEventException;

final readonly class GetLifeEventHandler
{
    public function __construct(private LifeEventAccess $access, private LifeEventReader $events, private ViewBuilder $views)
    {
    }

    public function handle(GetLifeEventQuery $q): LifeEventView
    {
        $this->access->read();
        // A restricted event the viewer may not see looks the same as one that does not exist.
        $row = $this->events->get($q->id, $this->access->canReadNotes()) ?? throw LifeEventException::missing('Life event');

        return $this->views->build([$row])[0];
    }
}
