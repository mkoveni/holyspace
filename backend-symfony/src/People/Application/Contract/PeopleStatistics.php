<?php

declare(strict_types=1);

namespace App\People\Application\Contract;

use DateTimeImmutable;

/** Counts for dashboards. Deceased and archived people are never counted. */
interface PeopleStatistics
{
    /** People whose membership is ACTIVE_MEMBER. */
    public function activeMembers(): int;

    /** People registered at or after $from and before $until. */
    public function registeredBetween(DateTimeImmutable $from, DateTimeImmutable $until): int;
}
