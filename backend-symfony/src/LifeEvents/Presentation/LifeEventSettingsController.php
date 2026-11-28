<?php

declare(strict_types=1);

namespace App\LifeEvents\Presentation;

use App\IdentityAccess\Application\Contract\AuthenticatedAccount;
use App\LifeEvents\Application\Command\UpdateSettings\UpdateSettingsCommand;
use App\LifeEvents\Application\Query\GetSettings\GetSettingsHandler;
use App\LifeEvents\Domain\DigestSchedule;
use App\LifeEvents\Presentation\Request\SettingsRequest;
use App\Shared\Application\CommandBus;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api/life-events-settings')]
final readonly class LifeEventSettingsController
{
    public function __construct(private CommandBus $commands, private AuthenticatedAccount $account, private GetSettingsHandler $settings)
    {
    }

    #[IsGranted('life_events.read|life_events.manage')]
    #[Route('', methods: ['GET'])]
    public function show(): JsonResponse
    {
        $s = $this->settings->handle();

        return new JsonResponse([
            'weekStart' => $s->weekStart,
            'timeZone' => $s->timeZone,
            'digestEnabled' => $s->digest->enabled,
            'digestSendTime' => $s->digest->sendTime,
            'digestTimeZone' => $s->digest->timeZone,
            'digestSendEmpty' => $s->digest->sendEmpty,
            'version' => $s->version,
        ]);
    }

    #[IsGranted('life_events.settings.manage')]
    #[Route('', methods: ['PUT'])]
    public function update(#[MapRequestPayload] SettingsRequest $b): Response
    {
        $this->commands->dispatch(new UpdateSettingsCommand(
            $this->account->requireAccount(),
            $b->weekStart,
            DigestSchedule::of($b->digestEnabled, $b->digestSendTime, $b->digestTimeZone, $b->digestSendEmpty),
            $b->expectedVersion,
            $b->churchTimeZone,
        ));

        return new Response(status: 204);
    }
}
