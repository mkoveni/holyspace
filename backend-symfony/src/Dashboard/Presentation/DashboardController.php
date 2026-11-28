<?php

declare(strict_types=1);

namespace App\Dashboard\Presentation;

use App\Dashboard\Application\Query\GetDashboard\DashboardView;
use App\Dashboard\Application\Query\GetDashboard\GetDashboardHandler;
use App\Dashboard\Application\Query\GetDashboard\GetDashboardQuery;
use App\Dashboard\Domain\Metric;
use App\LifeEvents\Application\Contract\Occurrence;
use App\LifeEvents\Application\Contract\PersonName;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\Routing\Attribute\Route;

/** The home screen. Open to any signed-in account: it returns only the sections that account may see. */
#[Route('/api/dashboard')]
final readonly class DashboardController
{
    public function __construct(private GetDashboardHandler $dashboard)
    {
    }

    #[Route('', methods: ['GET'])]
    public function show(#[MapQueryParameter] string $period = 'month'): JsonResponse
    {
        return new JsonResponse(self::json($this->dashboard->handle(new GetDashboardQuery($period))));
    }

    /** @return array<string, mixed> */
    private static function json(DashboardView $v): array
    {
        return [
            'period' => $v->period,
            'from' => $v->from->iso(),
            'to' => $v->to->iso(),
            'timeZone' => $v->timeZone,
            'metrics' => array_map(static fn (Metric $m): array => [
                'key' => $m->key,
                'label' => $m->label,
                'definition' => $m->definition,
                'period' => $m->period,
                'value' => $m->value,
                'status' => $m->status->value,
                'note' => $m->note,
                'asOf' => $m->asOf->format(\DATE_ATOM),
            ], $v->metrics),
            'lifeEvents' => null === $v->lifeEvents ? null : [
                'today' => array_map(static fn (Occurrence $o): array => [
                    'eventId' => $o->eventId,
                    'typeCode' => $o->typeCode,
                    'typeLabel' => $o->typeLabel,
                    'on' => $o->on->iso(),
                    'years' => $o->years,
                    'people' => array_map(static fn (PersonName $p): array => ['id' => $p->id, 'name' => $p->name], $o->people),
                ], $v->lifeEvents->today),
                'upcomingCount' => $v->lifeEvents->upcomingCount,
                'upcomingDays' => $v->lifeEvents->upcomingDays,
            ],
            'lifeEventsUnavailable' => $v->lifeEventsFailed,
        ];
    }
}
