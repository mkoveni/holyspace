<?php

declare(strict_types=1);

namespace App\LifeEvents\Application\Contract;

use App\LifeEvents\Domain\DigestSchedule;

interface SettingsReader
{
    /** @return int ISO weekday the church week starts on */
    public function weekStart(): int;

    public function digest(): DigestSchedule;

    public function version(): int;
}
