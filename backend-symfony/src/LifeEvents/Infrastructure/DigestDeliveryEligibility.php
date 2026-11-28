<?php

declare(strict_types=1);

namespace App\LifeEvents\Infrastructure;

use App\Communications\Application\Contract\DeliveryEligibility;
use App\Communications\Application\Contract\DeliverySnapshot;
use App\IdentityAccess\Application\Contract\AccountReader;
use App\IdentityAccess\Application\Contract\PermissionChecker;
use App\IdentityAccess\Application\Contract\ResponsibleAccountDirectory;
use App\LifeEvents\Application\Command\QueueDailyDigest\QueueDailyDigestHandler;
use App\LifeEvents\Application\Contract\SettingsReader;
use App\LifeEvents\Application\Digest\DigestPlanner;
use App\LifeEvents\Domain\Repository\DigestRepository;
use DateTimeImmutable;

/**
 * Judged again before every send, so a digest never goes to someone who has since lost access, changed address or been
 * switched off, and a day-old "today" is blocked instead of arriving late. The system queues and retries digests;
 * everything else (cancelling one, say) needs a person holding the settings permission.
 */
final readonly class DigestDeliveryEligibility implements DeliveryEligibility
{
    private const int FRESH_FOR_SECONDS = 86_400;

    public function __construct(
        private DigestRepository $digests,
        private ResponsibleAccountDirectory $accounts,
        private AccountReader $accountReader,
        private SettingsReader $settings,
        private PermissionChecker $auth,
    ) {
    }

    public function sourceContext(): string
    {
        return QueueDailyDigestHandler::SOURCE;
    }

    public function authorize(DeliverySnapshot $delivery, string $actor, string $operation): void
    {
        if (QueueDailyDigestHandler::SYSTEM_ACTOR === $actor && QueueDailyDigestHandler::SYSTEM_ACTOR === $delivery->approvedBy
            && \in_array($operation, ['queue', 'retry'], true) && null !== $this->digests->findByDelivery($delivery->id)) {
            return;
        }
        $this->auth->requireActorPermission($actor, 'life_events.settings.manage');
    }

    public function eligible(DeliverySnapshot $delivery, DateTimeImmutable $at): bool
    {
        if (QueueDailyDigestHandler::SYSTEM_ACTOR !== $delivery->approvedBy || !$this->settings->digest()->enabled) {
            return false;
        }
        $digest = $this->digests->findByDelivery($delivery->id);
        if (null === $digest || $digest->id !== $delivery->communicationId || $digest->reviewHash !== $delivery->reviewHash
            || $at->getTimestamp() - $delivery->approvedAt->getTimestamp() > self::FRESH_FOR_SECONDS) {
            return false;
        }
        if (!$this->accounts->eligible($digest->accountId, DigestPlanner::PERMISSION) || !$this->accounts->eligible($digest->accountId, 'life_events.read')) {
            return false;
        }

        return 0 === strcasecmp(trim($this->accountReader->find($digest->accountId)->email ?? ''), $delivery->recipient);
    }
}
