<?php

declare(strict_types=1);

namespace App\LifeEvents\Application\Command\RestoreLifeEvent;

use App\Shared\Application\Command;

/** @implements Command<null> */
final readonly class RestoreLifeEventCommand implements Command
{
    public function __construct(public string $actorId, public string $eventId, public int $expectedVersion)
    {
    }
}
