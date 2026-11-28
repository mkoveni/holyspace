<?php

declare(strict_types=1);

namespace App\Events\Ticketing\Application;

use App\Communications\Application\Contract\DeliverySnapshot;
use App\Events\Application\Contract\SystemDeliveryEvidence;

/** Ticket and credit-note emails are queued by the system after a verified payment; this judges their frozen evidence. */
final readonly class TicketDeliveryEvidence implements SystemDeliveryEvidence
{
    public function __construct(private TicketEmailEvidence $ticketEmails, private CreditNoteEmailEvidence $creditNoteEmails)
    {
    }

    public function templates(): array
    {
        return [TicketEmails::TEMPLATE, CreditNoteEmails::TEMPLATE];
    }

    public function stillValid(DeliverySnapshot $delivery): bool
    {
        if (null === $delivery->templateVersion || TicketEmails::SYSTEM_ACTOR !== $delivery->approvedBy) {
            return false;
        }
        $evidence = TicketEmails::TEMPLATE === $delivery->templateKey ? $this->ticketEmails : $this->creditNoteEmails;

        return $evidence->stillValid($delivery->communicationId, $delivery->id, $delivery->reviewHash, $delivery->recipient, $delivery->subject, $delivery->body, $delivery->templateVersion);
    }
}
