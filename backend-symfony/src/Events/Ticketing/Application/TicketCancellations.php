<?php

declare(strict_types=1);

namespace App\Events\Ticketing\Application;

use App\Events\Application\Contract\OccurrenceCancellationListener;
use App\Events\Ticketing\Domain\Repository\TicketRepository;
use Psr\Clock\ClockInterface;

/**
 * A cancelled occurrence cannot honour paid tickets, so every paid order goes to REFUND_REVIEW (design 5.11). Nothing is
 * refunded here; staff refund in the Yoco dashboard and the webhook closes the order. Runs inside the cancel transaction,
 * after the occurrence is locked, so it respects the occurrence → ticket order lock order.
 */
final readonly class TicketCancellations implements OccurrenceCancellationListener
{
    public function __construct(private TicketRepository $tickets, private ClockInterface $clock)
    {
    }

    public function cancelled(string $occurrenceId): void
    {
        $this->occurrenceCancelled($occurrenceId);
    }

    public function occurrenceCancelled(string $occurrenceId): int
    {
        $this->tickets->lockOccurrence($occurrenceId);
        $now = $this->clock->now();
        $flagged = $this->tickets->flagPaidForRefund($occurrenceId);
        foreach ($flagged as $id) {
            $this->tickets->audit($id, 'TICKET_EVENT_CANCELLED', 'The event was cancelled; refund this order in the Yoco dashboard.', $now);
        }

        return \count($flagged);
    }
}
