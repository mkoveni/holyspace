<?php

declare(strict_types=1);

namespace App\Events\Application\Contract;

/**
 * Implemented by the module that sells public admission (Ticketing), so readiness and closeout can count the door
 * without Events knowing how admission is sold. Read-only.
 */
interface PublicAdmissionSource
{
    public function counts(string $occurrenceId): PublicAdmissionCounts;
}
