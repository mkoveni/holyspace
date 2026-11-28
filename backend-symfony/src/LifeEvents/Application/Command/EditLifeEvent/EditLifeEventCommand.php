<?php

declare(strict_types=1);

namespace App\LifeEvents\Application\Command\EditLifeEvent;

use App\LifeEvents\Domain\EventDate;
use App\LifeEvents\Domain\Visibility;
use App\Shared\Application\Command;

/** @implements Command<null> */
final readonly class EditLifeEventCommand implements Command
{
    /** @param list<string> $personIds */
    public function __construct(
        public string $actorId,
        public string $eventId,
        public EventDate $date,
        public array $personIds,
        public string $description,
        /** null keeps the stored notes; a value needs life_events.notes.read */
        public ?string $notes,
        /** null keeps the stored visibility; a value needs life_events.notes.read */
        public ?Visibility $visibility,
        public int $expectedVersion,
    ) {
    }
}
