<?php

declare(strict_types=1);

namespace App\LifeEvents\Presentation;

use App\IdentityAccess\Application\Contract\AuthenticatedAccount;
use App\LifeEvents\Application\Command\ArchiveLifeEvent\ArchiveLifeEventCommand;
use App\LifeEvents\Application\Command\EditLifeEvent\EditLifeEventCommand;
use App\LifeEvents\Application\Command\RecordLifeEvent\RecordLifeEventCommand;
use App\LifeEvents\Application\Command\RestoreLifeEvent\RestoreLifeEventCommand;
use App\LifeEvents\Application\Contract\TypeView;
use App\LifeEvents\Application\Query\GetLifeEvent\GetLifeEventHandler;
use App\LifeEvents\Application\Query\GetLifeEvent\GetLifeEventQuery;
use App\LifeEvents\Application\Query\ListLifeEvents\ListLifeEventsHandler;
use App\LifeEvents\Application\Query\ListLifeEvents\ListLifeEventsQuery;
use App\LifeEvents\Application\Query\ListPersonLifeEvents\ListPersonLifeEventsHandler;
use App\LifeEvents\Application\Query\ListPersonLifeEvents\ListPersonLifeEventsQuery;
use App\LifeEvents\Application\Query\ListTypes\ListTypesHandler;
use App\LifeEvents\Application\Query\ListUpcoming\ListUpcomingHandler;
use App\LifeEvents\Application\Query\ListUpcoming\ListUpcomingQuery;
use App\LifeEvents\Domain\EventDate;
use App\LifeEvents\Domain\Visibility;
use App\LifeEvents\Presentation\Request\LifeEventRequest;
use App\LifeEvents\Presentation\Request\VersionRequest;
use App\Shared\Application\CommandBus;
use App\Shared\Presentation\PathUuid;
use Symfony\Component\HttpFoundation\Exception\BadRequestException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/** Staff view and upkeep of life events. Handlers check each permission themselves. */
#[Route('/api/life-events')]
final readonly class LifeEventsController
{
    public function __construct(
        private CommandBus $commands,
        private AuthenticatedAccount $account,
        private GetLifeEventHandler $events,
        private ListLifeEventsHandler $list,
        private ListTypesHandler $types,
        private ListPersonLifeEventsHandler $forPerson,
        private ListUpcomingHandler $upcoming,
    ) {
    }

    #[IsGranted('life_events.read|life_events.manage')]
    #[Route('', methods: ['GET'])]
    public function index(
        #[MapQueryParameter] ?string $type = null,
        #[MapQueryParameter] ?string $status = null,
        #[MapQueryParameter(filter: \FILTER_VALIDATE_INT, validationFailedStatusCode: 400)] int $limit = 25,
        #[MapQueryParameter(filter: \FILTER_VALIDATE_INT, validationFailedStatusCode: 400)] int $offset = 0,
    ): JsonResponse {
        $page = $this->list->handle(new ListLifeEventsQuery($type, $status, $limit, $offset));

        return new JsonResponse(['items' => array_map(LifeEventsJson::view(...), $page->items), 'total' => $page->total]);
    }

    /** Recurring birthdays and anniversaries for today, this week, a month (any month, for the calendar) or a year. */
    #[IsGranted('life_events.read|life_events.manage')]
    #[Route('/upcoming', methods: ['GET'])]
    public function upcoming(
        #[MapQueryParameter] string $scope = 'month',
        #[MapQueryParameter] ?string $type = null,
        #[MapQueryParameter(filter: \FILTER_VALIDATE_INT, validationFailedStatusCode: 400)] ?int $year = null,
        #[MapQueryParameter(filter: \FILTER_VALIDATE_INT, validationFailedStatusCode: 400)] ?int $month = null,
    ): JsonResponse {
        if (null !== $month && ($month < 1 || $month > 12)) {
            throw new BadRequestException('month must be 1 to 12.');
        }
        if (null !== $year && ($year < 1900 || $year > 2200)) {
            throw new BadRequestException('year is out of range.');
        }
        $result = $this->upcoming->handle(new ListUpcomingQuery($scope, $type, $year, $month));

        return new JsonResponse([
            'scope' => $result->scope,
            'from' => $result->from->iso(),
            'to' => $result->to->iso(),
            'today' => $result->today->iso(),
            'timeZone' => $result->timeZone,
            'items' => array_map(LifeEventsJson::occurrence(...), $result->items),
        ]);
    }

    #[IsGranted('life_events.read|life_events.manage')]
    #[Route('/types', methods: ['GET'])]
    public function types(): JsonResponse
    {
        return new JsonResponse(['items' => array_map(static fn (TypeView $t): array => [
            'code' => $t->code, 'label' => $t->label, 'recursAnnually' => $t->recursAnnually,
            'minParticipants' => $t->minParticipants, 'maxParticipants' => $t->maxParticipants, 'shownInCalendar' => $t->shownInCalendar,
        ], $this->types->handle())]);
    }

    #[IsGranted('life_events.read|life_events.manage')]
    #[Route('/people/{personId}', methods: ['GET'])]
    public function forPerson(#[PathUuid] string $personId): JsonResponse
    {
        return new JsonResponse(['items' => array_map(LifeEventsJson::view(...), $this->forPerson->handle(new ListPersonLifeEventsQuery($personId)))]);
    }

    #[IsGranted('life_events.read|life_events.manage')]
    #[Route('/{id}', methods: ['GET'])]
    public function show(#[PathUuid] string $id): JsonResponse
    {
        return new JsonResponse(LifeEventsJson::view($this->events->handle(new GetLifeEventQuery($id))));
    }

    #[IsGranted('life_events.manage')]
    #[Route('', methods: ['POST'])]
    public function record(#[MapRequestPayload] LifeEventRequest $b): JsonResponse
    {
        if (null === $b->requestId || null === $b->typeCode) {
            throw new BadRequestException('requestId and typeCode are required.');
        }
        $id = $this->commands->dispatch(new RecordLifeEventCommand(
            $this->account->requireAccount(),
            strtolower($b->requestId),
            strtoupper($b->typeCode),
            EventDate::parse($b->date),
            array_map('strtolower', $b->personIds),
            $b->description,
            $b->notes ?? '',
            Visibility::from($b->visibility ?? 'STAFF'),
        ));

        return new JsonResponse(['id' => $id], 201);
    }

    #[IsGranted('life_events.manage')]
    #[Route('/{id}', methods: ['PUT'])]
    public function edit(#[PathUuid] string $id, #[MapRequestPayload] LifeEventRequest $b): Response
    {
        if (null === $b->expectedVersion) {
            throw new BadRequestException('expectedVersion is required.');
        }
        $this->commands->dispatch(new EditLifeEventCommand(
            $this->account->requireAccount(),
            $id,
            EventDate::parse($b->date),
            array_map('strtolower', $b->personIds),
            $b->description,
            $b->notes,
            null === $b->visibility ? null : Visibility::from($b->visibility),
            $b->expectedVersion,
        ));

        return new Response(status: 204);
    }

    #[IsGranted('life_events.manage')]
    #[Route('/{id}/archive', methods: ['POST'])]
    public function archive(#[PathUuid] string $id, #[MapRequestPayload] VersionRequest $b): Response
    {
        $this->commands->dispatch(new ArchiveLifeEventCommand($this->account->requireAccount(), $id, $b->expectedVersion));

        return new Response(status: 204);
    }

    #[IsGranted('life_events.manage')]
    #[Route('/{id}/restore', methods: ['POST'])]
    public function restore(#[PathUuid] string $id, #[MapRequestPayload] VersionRequest $b): Response
    {
        $this->commands->dispatch(new RestoreLifeEventCommand($this->account->requireAccount(), $id, $b->expectedVersion));

        return new Response(status: 204);
    }
}
