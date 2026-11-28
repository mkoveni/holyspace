<?php

declare(strict_types=1);

namespace App\LifeEvents\Application;

use App\LifeEvents\Domain\EventDate;
use App\LifeEvents\Domain\LifeEvent;
use App\LifeEvents\Domain\LifeEventException;
use App\LifeEvents\Domain\LifeEventType;
use App\LifeEvents\Domain\Repository\LifeEventRepository;
use App\LifeEvents\Domain\Visibility;
use App\People\Application\Contract\BirthDateChangeListener;
use App\Shared\Application\IdGenerator;
use App\Shared\Domain\CalendarDate;
use DateTimeImmutable;

/**
 * Keeps the birthday event in step when staff edit a date of birth in People. Runs in People's transaction.
 * Clearing the date archives the birthday; a person with a month-and-day-only birthday is not touched
 * unless People sets a full date.
 */
final readonly class BirthdaySync implements BirthDateChangeListener
{
    public function __construct(private LifeEventRepository $events, private IdGenerator $ids)
    {
    }

    public function changed(string $actorId, string $personId, ?CalendarDate $before, ?CalendarDate $after, DateTimeImmutable $now): void
    {
        $type = $this->events->type(LifeEventType::BIRTHDAY) ?? throw LifeEventException::missing('Birthday event type');
        $existing = $this->events->findActiveForPerson(LifeEventType::BIRTHDAY, $personId);
        if (null === $after) {
            if (null !== $existing && null !== $before) {
                $this->events->save($existing->archive($existing->revision->version, $now));
                $this->events->audit($actorId, 'life_event.archived', $existing->id, $now);
            }

            return;
        }
        $date = EventDate::of($after->month(), $after->dayOfMonth(), $after->year());
        if (null === $existing) {
            $event = LifeEvent::record($this->ids->uuid(), $type, $date, [$personId], '', '', Visibility::Staff, $actorId, $now);
            $this->events->insert($event);
            $this->events->audit($actorId, 'life_event.recorded', $event->id, $now);

            return;
        }
        $this->events->save($existing->correct($type, $date, [$personId], $existing->description, $existing->notes, $existing->visibility, $existing->revision->version, $now));
        $this->events->audit($actorId, 'life_event.corrected', $existing->id, $now);
    }
}
