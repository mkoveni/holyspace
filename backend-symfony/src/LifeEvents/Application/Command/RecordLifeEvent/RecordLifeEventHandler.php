<?php

declare(strict_types=1);

namespace App\LifeEvents\Application\Command\RecordLifeEvent;

use App\LifeEvents\Application\BirthdayDates;
use App\LifeEvents\Application\LifeEventAccess;
use App\LifeEvents\Application\PersonChecks;
use App\LifeEvents\Domain\LifeEvent;
use App\LifeEvents\Domain\LifeEventException;
use App\LifeEvents\Domain\Repository\LifeEventRepository;
use App\LifeEvents\Domain\Visibility;
use App\Shared\Application\CommandHandler;
use Psr\Clock\ClockInterface;

/** Idempotent on the request id: a retry returns the same event. */
final readonly class RecordLifeEventHandler implements CommandHandler
{
    public function __construct(
        private LifeEventAccess $access,
        private PersonChecks $people,
        private LifeEventRepository $events,
        private ClockInterface $clock,
        private BirthdayDates $birthdays,
    ) {
    }

    /** @return string the event id, which is the request id */
    public function handle(RecordLifeEventCommand $c): string
    {
        $this->access->manage($c->actorId);
        if ('' !== trim($c->notes) || Visibility::Staff !== $c->visibility) {
            $this->access->requireNotes();
        }
        $this->people->lockAll($c->personIds);
        $existing = $this->events->findForUpdate($c->requestId);
        if (null !== $existing) {
            return $existing->id;
        }
        $type = $this->events->type($c->typeCode) ?? throw LifeEventException::invalid('Choose an existing event type.');
        if ($type->onePerPerson && null !== $this->events->findActiveForPerson($type->code, $c->personIds[0])) {
            throw LifeEventException::conflict(sprintf('This person already has a %s. Edit it instead.', strtolower($type->label)));
        }
        $now = $this->clock->now();
        $event = LifeEvent::record($c->requestId, $type, $c->date, $c->personIds, $c->description, $c->notes, $c->visibility, $c->actorId, $now);
        $this->events->insert($event);
        $this->events->audit($c->actorId, 'life_event.recorded', $event->id, $now);
        $this->birthdays->publish($c->actorId, $event, $now);

        return $event->id;
    }
}
