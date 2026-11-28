<?php

declare(strict_types=1);

namespace App\LifeEvents\Application\Command\RecordLifeEvent;

use App\LifeEvents\Domain\EventDate;
use App\LifeEvents\Domain\Visibility;
use App\Shared\Application\Command;

/** @implements Command<string> */
final readonly class RecordLifeEventCommand implements Command
{
    /** @param list<string> $personIds the first is the subject; a second is the spouse */
    public function __construct(
        public string $actorId,
        public string $requestId,
        public string $typeCode,
        public EventDate $date,
        public array $personIds,
        public string $description,
        public string $notes,
        public Visibility $visibility,
    ) {
    }
}
