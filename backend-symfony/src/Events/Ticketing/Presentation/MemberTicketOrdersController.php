<?php

declare(strict_types=1);

namespace App\Events\Ticketing\Presentation;

use App\Events\Domain\EventException;
use App\Events\Ticketing\Application\PublicTicketOrders;
use App\Events\Ticketing\Application\TicketOrderStarter;
use App\Events\Ticketing\Presentation\Request\MemberTicketOrderRequest;
use App\IdentityAccess\Application\Contract\AuthenticatedAccount;
use App\Payments\Application\Contract\GuestAccess;
use App\Shared\Presentation\Json;
use App\Shared\Presentation\PathUuid;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Signed-in members (the mobile app) buy tickets for public paid events. This is the public order flow without the captcha,
 * which a native app cannot show: the authenticated account stands in for it. Prices still come from the server and the
 * same throttles apply. The buyer then reads the order and wallet with the same token endpoints as everyone else.
 */
final readonly class MemberTicketOrdersController
{
    public function __construct(
        private TicketOrderStarter $starter,
        private PublicTicketOrders $orders,
        private AuthenticatedAccount $account,
        private GuestAccess $access,
        #[Autowire(service: 'limiter.public_tickets')]
        private RateLimiterFactoryInterface $perClient,
        #[Autowire(service: 'limiter.public_tickets_email')]
        private RateLimiterFactoryInterface $perEmail,
        #[Autowire(service: 'limiter.public_tickets_event')]
        private RateLimiterFactoryInterface $perEvent,
    ) {
    }

    #[Route('/api/member/events/{occurrenceId}/ticket-orders', methods: ['POST'])]
    public function order(#[PathUuid] string $occurrenceId, Request $request, #[MapRequestPayload] MemberTicketOrderRequest $b): JsonResponse
    {
        $account = $this->account->requireAccount();
        $email = TicketOrderStarter::email((string) $b->email);
        if (!$this->perClient->create('member-'.$account)->consume()->isAccepted()
            || !$this->perEmail->create($this->access->emailHash($email))->consume()->isAccepted()
            || !$this->perEvent->create($occurrenceId)->consume()->isAccepted()) {
            throw EventException::throttled('Too many attempts. Please wait a while and try again, or contact the church office.');
        }
        $quantities = [];
        foreach ((array) $b->quantities as $typeId => $quantity) {
            if (!\is_int($quantity)) {
                throw EventException::invalid('Choose how many of each ticket type you want.');
            }
            $quantities[(string) $typeId] = $quantity;
        }
        $started = $this->starter->start(strtolower((string) $b->requestId), $occurrenceId, $quantities, $b->name, $email, $b->billing);
        $this->orders->claim($started->orderId, $account);

        $response = new JsonResponse([
            'id' => $started->orderId,
            'accessToken' => $started->accessToken,
            'status' => $started->status,
            'totalMinor' => $started->totalMinor,
            'checkout' => null === $started->checkout ? null : ['id' => $started->checkout->id, 'url' => $started->checkout->url],
        ], 201);
        $response->headers->set('Cache-Control', 'no-store');

        return $response;
    }

    /** The signed-in member's ticket orders from every device, each with the token to read its status and wallet. */
    #[Route('/api/member/ticket-orders', methods: ['GET'])]
    public function mine(): JsonResponse
    {
        $response = new JsonResponse(['orders' => array_map(static fn (array $o): array => [
            'id' => $o['id'],
            'accessToken' => $o['accessToken'],
            'state' => $o['state'],
            'title' => $o['title'],
            'startsAt' => Json::instant($o['startsAt']),
            'timeZone' => $o['timeZone'],
            'totalMinor' => $o['totalMinor'],
            'seats' => $o['seats'],
            'createdAt' => Json::instant($o['createdAt']),
        ], $this->orders->forAccount($this->account->requireAccount()))]);
        $response->headers->set('Cache-Control', 'no-store');

        return $response;
    }
}
