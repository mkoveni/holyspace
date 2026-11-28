<?php

declare(strict_types=1);

namespace App\LifeEvents\Presentation;

use App\LifeEvents\Application\Query\ListDigests\DigestLogEntry;
use App\LifeEvents\Application\Query\ListDigests\ListDigestsHandler;
use App\LifeEvents\Application\Query\ListDigests\ListDigestsQuery;
use App\Shared\Domain\CalendarDate;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/** Delivery log of the daily email, for the people who manage its settings. */
#[Route('/api/life-events-digests')]
final readonly class LifeEventDigestsController
{
    public function __construct(private ListDigestsHandler $digests)
    {
    }

    #[IsGranted('life_events.settings.manage')]
    #[Route('', methods: ['GET'])]
    public function index(#[MapQueryParameter] ?string $date = null): JsonResponse
    {
        $entries = $this->digests->handle(new ListDigestsQuery(null === $date ? null : CalendarDate::parse($date)));

        return new JsonResponse(['items' => array_map(static fn (DigestLogEntry $e): array => [
            'id' => $e->id,
            'accountId' => $e->accountId,
            'recipient' => $e->recipient,
            'outcome' => $e->outcome->value,
            'eventCount' => $e->eventCount,
            'retries' => $e->retries,
            'errorCode' => $e->errorCode,
            'deliveryStatus' => $e->deliveryStatus,
            'deliveryAttempts' => $e->deliveryAttempts,
            'deliveryError' => $e->deliveryError,
            'updatedAt' => $e->updatedAt->format(\DATE_ATOM),
        ], $entries)]);
    }
}
