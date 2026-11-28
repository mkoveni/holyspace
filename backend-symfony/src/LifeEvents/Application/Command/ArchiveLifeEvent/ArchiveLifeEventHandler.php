<?php

declare(strict_types=1);

namespace App\LifeEvents\Application\Command\ArchiveLifeEvent;

use App\LifeEvents\Application\LifeEventAccess;
use App\LifeEvents\Domain\LifeEventException;
use App\LifeEvents\Domain\Repository\LifeEventRepository;
use App\Shared\Application\CommandHandler;
use Psr\Clock\ClockInterface;

final readonly class ArchiveLifeEventHandler implements CommandHandler
{
    public function __construct(
        private LifeEventAccess $access,
        private LifeEventRepository $events,
        private ClockInterface $clock,
    ) {
    }

    public function handle(ArchiveLifeEventCommand $c): void
    {
        $this->access->manage($c->actorId);
        $event = $this->events->findForUpdate($c->eventId) ?? throw LifeEventException::missing('Life event');
        $now = $this->clock->now();
        $this->events->save($event->archive($c->expectedVersion, $now));
        $this->events->audit($c->actorId, 'life_event.archived', $event->id, $now);
    }
}
