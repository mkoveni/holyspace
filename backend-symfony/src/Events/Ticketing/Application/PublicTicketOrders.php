<?php

declare(strict_types=1);

namespace App\Events\Ticketing\Application;

use App\Events\Domain\EventException;
use App\Events\Ticketing\Application\Contract\TicketCatalog;
use App\Events\Ticketing\Domain\Repository\TicketRepository;
use App\Events\Ticketing\Domain\TicketFeeSettings;
use App\Events\Ticketing\Domain\TicketOrder;
use App\Payments\Application\Contract\GuestAccess;
use DateTimeImmutable;

/** What a buyer sees of their own order. A wrong token and an unknown order are the same "not found". */
final readonly class PublicTicketOrders
{
    public function __construct(private TicketRepository $tickets, private TicketIssuer $issuer, private GuestAccess $access, private TicketCatalog $catalog, private TicketInvoices $invoices)
    {
    }

    public function fees(): TicketFeeSettings
    {
        return $this->tickets->fees();
    }

    /** @return array{id: string, state: string, totalMinor: int, seats: int, walletToken: ?string} */
    public function status(string $accessHash): array
    {
        $order = $this->tickets->byAccess($accessHash) ?? throw EventException::missing('Ticket order');
        $state = self::state($order);

        return [
            'id' => $order->id,
            'state' => $state,
            'totalMinor' => $order->totalMinor,
            'seats' => $order->seats(),
            'walletToken' => 'PAID' === $state ? $this->access->token('wallet-'.$order->id) : null,
        ];
    }

    /**
     * @return array{orderId: string, state: string, title: string, startsAt: DateTimeImmutable, endsAt: DateTimeImmutable, timeZone: string, venueName: string, venueAddress: string, subtotalMinor: int, feeMinor: int, totalMinor: int, tickets: list<array{id: string, type: string, holder: string, status: string, code: ?string}>, documents: array<string, mixed>|null}
     */
    public function wallet(string $walletHash): array
    {
        $order = $this->tickets->byWallet($walletHash) ?? throw EventException::missing('Ticket order');
        $event = $this->catalog->event($order->occurrenceId) ?? throw EventException::missing('Event');
        $tickets = [];
        foreach ($this->tickets->tickets($order->id) as $t) {
            $tickets[] = ['id' => $t['id'], 'type' => $t['typeName'], 'holder' => $t['holder'], 'status' => $t['status'], 'code' => 'VOID' === $t['status'] ? null : $this->issuer->code($t['id'])];
        }

        return [
            'orderId' => $order->id,
            'state' => self::state($order),
            'title' => $event['title'],
            'startsAt' => $event['startsAt'],
            'endsAt' => $event['endsAt'],
            'timeZone' => $event['timeZone'],
            'venueName' => $event['venueName'],
            'venueAddress' => $event['venueAddress'],
            'subtotalMinor' => $order->subtotalMinor,
            'feeMinor' => $order->feeMinor,
            'totalMinor' => $order->totalMinor,
            'tickets' => $tickets,
            'documents' => $this->invoices->documentsOf($order->id),
        ];
    }

    public function claim(string $orderId, string $accountId): void
    {
        $this->tickets->claim($orderId, $accountId);
    }

    /**
     * A signed-in member's own orders, newest first, each with the buyer token so any of their devices can open it.
     *
     * @return list<array{id: string, accessToken: string, state: string, title: string, startsAt: DateTimeImmutable, timeZone: string, totalMinor: int, seats: int, createdAt: DateTimeImmutable}>
     */
    public function forAccount(string $accountId): array
    {
        $out = [];
        foreach ($this->tickets->ordersOfAccount($accountId, 50) as $id) {
            $order = $this->tickets->find($id);
            $event = null === $order ? null : $this->catalog->event($order->occurrenceId);
            if (null === $order || null === $event) {
                continue;
            }
            $out[] = ['id' => $order->id, 'accessToken' => $this->access->token($order->id), 'state' => self::state($order), 'title' => $event['title'], 'startsAt' => $event['startsAt'], 'timeZone' => $event['timeZone'], 'totalMinor' => $order->totalMinor, 'seats' => $order->seats(), 'createdAt' => $order->createdAt];
        }

        return $out;
    }

    private static function state(TicketOrder $order): string
    {
        return match ($order->status) {
            'RESERVED' => 'AWAITING_PAYMENT',
            'PAID', 'PARTIALLY_REFUNDED' => 'PAID',
            'EXPIRED' => 'EXPIRED',
            'RELEASED' => 'TEST_PAYMENT',
            'REFUNDED' => 'REFUNDED',
            default => 'IN_REVIEW',
        };
    }
}
