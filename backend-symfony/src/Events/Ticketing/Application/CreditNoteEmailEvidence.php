<?php

declare(strict_types=1);

namespace App\Events\Ticketing\Application;

use App\Events\Ticketing\Domain\Repository\TicketInvoiceRepository;
use App\Events\Ticketing\Domain\Repository\TicketRepository;
use App\Payments\Application\Contract\PayloadVault;

/**
 * Judges a frozen credit-note email before each send: it is the one that was queued for that credit note, the buyer's address
 * is unchanged and the content is exactly what was approved. The order need not be paid; a credit note records a refund.
 */
final readonly class CreditNoteEmailEvidence
{
    public function __construct(private TicketRepository $tickets, private TicketInvoiceRepository $invoices, private PayloadVault $vault)
    {
    }

    public function stillValid(string $communicationId, string $deliveryId, string $reviewHash, string $recipient, string $subject, string $html, int $version): bool
    {
        $email = $this->invoices->creditEmailById($communicationId);
        if (null === $email || $email['deliveryId'] !== $deliveryId || $email['reviewHash'] !== $reviewHash) {
            return false;
        }
        $order = $this->tickets->find($email['orderId']);

        return null !== $order && $this->vault->decrypt($order->buyerEmailEncrypted) === $recipient
            && CreditNoteEmails::hash($email['creditNoteId'], $recipient, $subject, $html, $version) === $reviewHash;
    }
}
