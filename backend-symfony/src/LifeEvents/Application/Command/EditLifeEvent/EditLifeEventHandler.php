<?php

declare(strict_types=1);

namespace App\LifeEvents\Application\Command\EditLifeEvent;

use App\LifeEvents\Application\BirthdayDates;
use App\LifeEvents\Application\LifeEventAccess;
use App\LifeEvents\Application\PersonChecks;
use App\LifeEvents\Domain\LifeEventException;
use App\LifeEvents\Domain\Repository\LifeEventRepository;
use App\Shared\Application\CommandHandler;
use Psr\Clock\ClockInterface;

final readonly class EditLifeEventHandler implements CommandHandler
{
    public function __construct(
        private LifeEventAccess $access,
        private PersonChecks $people,
        private LifeEventRepository $events,
        private ClockInterface $clock,
        private BirthdayDates $birthdays,
    ) {
    }

    public function handle(EditLifeEventCommand $c): void
    {
        $this->access->manage($c->actorId);
        if (null !== $c->notes || null !== $c->visibility) {
            $this->access->requireNotes();
        }
        $this->people->lockAll($c->personIds);
        $event = $this->events->findForUpdate($c->eventId) ?? throw LifeEventException::missing('Life event');
        $type = $this->events->type($event->typeCode) ?? throw LifeEventException::missing('Event type');
        if ($type->onePerPerson && $c->personIds[0] !== $event->personIds()[0]) {
            throw LifeEventException::invalid('Archive this event and record a new one for the other person.');
        }
        if ($type->onePerPerson) {
            $other = $this->events->findActiveForPerson($type->code, $c->personIds[0]);
            if (null !== $other && $other->id !== $event->id) {
                throw LifeEventException::conflict(sprintf('This person already has a %s.', strtolower($type->label)));
            }
        }
        $now = $this->clock->now();
        $corrected = $event->correct($type, $c->date, $c->personIds, $c->description, $c->notes ?? $event->notes, $c->visibility ?? $event->visibility, $c->expectedVersion, $now);
        $this->events->save($corrected);
        $this->birthdays->publish($c->actorId, $corrected, $now);
        $this->events->audit($c->actorId, 'life_event.corrected', $event->id, $now);
    }
}
