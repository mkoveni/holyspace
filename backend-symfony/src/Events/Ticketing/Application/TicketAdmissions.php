<?php

declare(strict_types=1);

namespace App\Events\Ticketing\Application;

use App\Events\Application\Contract\PublicAdmissionCounts;
use App\Events\Application\Contract\PublicAdmissionSource;
use App\Events\Ticketing\Domain\Repository\TicketRepository;

/** Ticketing's answer to Events' door count: issued tickets are expected, scanned ones are in, voided ones are out. */
final readonly class TicketAdmissions implements PublicAdmissionSource
{
    public function __construct(private TicketRepository $tickets)
    {
    }

    public function counts(string $occurrenceId): PublicAdmissionCounts
    {
        $door = $this->tickets->scanCounts($occurrenceId);

        return new PublicAdmissionCounts($door['issued'] + $door['checkedIn'], $door['checkedIn'], $door['void']);
    }
}
