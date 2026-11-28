<?php

declare(strict_types=1);

namespace App\LifeEvents\Application\Command\RestoreLifeEvent;

use App\LifeEvents\Application\BirthdayDates;
use App\LifeEvents\Application\LifeEventAccess;
use App\LifeEvents\Domain\LifeEventException;
use App\LifeEvents\Domain\Repository\LifeEventRepository;
use App\Shared\Application\CommandHandler;
use Psr\Clock\ClockInterface;

final readonly class RestoreLifeEventHandler implements CommandHandler
{
    public function __construct(
        private LifeEventAccess $access,
        private LifeEventRepository $events,
        private ClockInterface $clock,
        private BirthdayDates $birthdays,
    ) {
    }

    public function handle(RestoreLifeEventCommand $c): void
    {
        $this->access->manage($c->actorId);
        $event = $this->events->findForUpdate($c->eventId) ?? throw LifeEventException::missing('Life event');
        $type = $this->events->type($event->typeCode) ?? throw LifeEventException::missing('Event type');
        if ($type->onePerPerson && null !== $this->events->findActiveForPerson($type->code, $event->personIds()[0])) {
            throw LifeEventException::conflict(sprintf('This person already has a %s.', strtolower($type->label)));
        }
        $now = $this->clock->now();
        $restored = $event->restore($c->expectedVersion, $now);
        $this->events->save($restored);
        $this->birthdays->publish($c->actorId, $restored, $now);
        $this->events->audit($c->actorId, 'life_event.restored', $event->id, $now);
    }
}
