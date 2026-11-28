<?php

declare(strict_types=1);

namespace App\LifeEvents\Application\Command\UpdateSettings;

use App\LifeEvents\Domain\DigestSchedule;
use App\Shared\Application\Command;

/** @implements Command<null> */
final readonly class UpdateSettingsCommand implements Command
{
    public function __construct(public string $actorId, public int $weekStart, public DigestSchedule $digest, public int $expectedVersion, public ?string $churchTimeZone = null)
    {
    }
}
