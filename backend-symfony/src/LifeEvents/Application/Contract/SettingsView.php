<?php

declare(strict_types=1);

namespace App\LifeEvents\Application\Contract;

use App\LifeEvents\Domain\DigestSchedule;

final readonly class SettingsView
{
    public function __construct(public int $weekStart, public string $timeZone, public DigestSchedule $digest, public int $version)
    {
    }
}
