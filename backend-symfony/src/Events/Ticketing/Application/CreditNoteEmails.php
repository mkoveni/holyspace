<?php

declare(strict_types=1);

namespace App\Events\Ticketing\Application;

use App\Communications\Application\Contract\DeliveryAttachment;
use App\Communications\Application\Contract\DeliverySnapshot;
use App\Communications\Application\Contract\EmailDeliveries;
use App\Communications\Application\Contract\EmailTemplates;
use App\Events\Ticketing\Application\Contract\TicketCatalog;
use App\Events\Ticketing\Domain\Repository\TicketInvoiceRepository;
use App\Events\Ticketing\Domain\Repository\TicketRepository;
use App\Payments\Application\Contract\GuestAccess;
use App\Payments\Application\Contract\PayloadVault;
use App\Shared\Application\IdGenerator;
use App\Shared\Application\UnitOfWork;
use Psr\Clock\ClockInterface;
use RuntimeException;
use Throwable;

/**
 * Emails each credit note to the buyer with the credit note as a PDF (design 5.8). Queued after the refund committed, in its
 * own transaction per note, so an email problem never undoes a refund; the next posting attempt retries what is missing, and a
 * note is emailed once.
 */
final readonly class CreditNoteEmails
{
    public const string TEMPLATE = 'events.credit-note';

    public function __construct(
        private TicketRepository $tickets,
        private TicketInvoiceRepository $invoices,
        private TicketInvoices $documents,
        private TicketCatalog $catalog,
        private EmailTemplates $templates,
        private EmailDeliveries $deliveries,
        private PayloadVault $vault,
        private GuestAccess $access,
        private UnitOfWork $transactions,
        private ClockInterface $clock,
        private IdGenerator $ids,
        private string $publicUrl,
    ) {
    }

    /** @return int how many emails were queued */
    public function queueMissing(string $orderId): int
    {
        $queued = 0;
        foreach ($this->invoices->creditNotesWithoutEmail($orderId) as $noteId) {
            try {
                $queued += $this->transactions->execute(fn (): int => $this->queueOne($orderId, $noteId));
            } catch (Throwable) {
                // Retried by the next posting attempt.
            }
        }

        return $queued;
    }

    private function queueOne(string $orderId, string $noteId): int
    {
        $found = $this->tickets->find($orderId);
        if (null === $found) {
            return 0;
        }
        $this->tickets->lockOccurrence($found->occurrenceId);
        $order = $this->tickets->lock($orderId);
        $document = $this->documents->documentsOf($orderId);
        if (null === $order || null === $document || !\in_array($noteId, $this->invoices->creditNotesWithoutEmail($orderId), true)) {
            return 0;
        }
        $note = null;
        /** @var list<array{id: string, number: string, issuedOn: string, totalMinor: int, vatMinor: int, lines: list<array{description: string, lineMinor: int}>}> $notes */
        $notes = $document['creditNotes'];
        foreach ($notes as $candidate) {
            if ($candidate['id'] === $noteId) {
                $note = $candidate;
            }
        }
        if (null === $note) {
            return 0;
        }
        $event = $this->catalog->event($order->occurrenceId) ?? throw new RuntimeException('Event missing.');
        $recipient = $this->vault->decrypt($order->buyerEmailEncrypted);
        $rendered = $this->templates->render(self::TEMPLATE, [
            'name' => $order->buyerName,
            'event' => $event['title'],
            'amount' => TicketInvoicePdf::money($note['totalMinor']),
            'number' => $note['number'],
            'reference' => strtoupper(substr($order->id, 0, 8)),
            'link' => rtrim($this->publicUrl, '/').'/tickets#'.$this->access->token('wallet-'.$order->id),
        ]);
        $id = $this->ids->uuid();
        $delivery = $this->ids->uuid();
        $now = $this->clock->now();
        $hash = self::hash($noteId, $recipient, $rendered->subject, $rendered->html, $rendered->version);
        $this->invoices->recordCreditEmail($id, $noteId, $order->id, $delivery, $hash, $now);
        $file = 'credit-note-'.preg_replace('/[^A-Za-z0-9._-]/', '', $note['number']).'.pdf';
        $this->deliveries->queue('events', new DeliverySnapshot(
            $delivery,
            $id,
            null,
            null,
            $recipient,
            $rendered->subject,
            $rendered->html,
            $hash,
            TicketEmails::SYSTEM_ACTOR,
            $now,
            $now,
            'QUEUED',
            0,
            '<'.$delivery.'@onechurch.delivery>',
            null,
            null,
            null,
            '',
            false,
            0,
            'text/html',
            self::TEMPLATE,
            $rendered->version,
            [new DeliveryAttachment($file, DeliveryAttachment::PDF, TicketInvoicePdf::renderCreditNote($document, $note))],
        ));
        $this->tickets->audit($order->id, 'CREDIT_NOTE_EMAIL_QUEUED', 'Credit note '.$note['number'].' emailed to the buyer.', $now);

        return 1;
    }

    public static function hash(string $creditNoteId, string $recipient, string $subject, string $html, int $version): string
    {
        return hash('sha256', json_encode(['credit-note-email', $creditNoteId, $recipient, $subject, $html, $version], \JSON_THROW_ON_ERROR));
    }
}
