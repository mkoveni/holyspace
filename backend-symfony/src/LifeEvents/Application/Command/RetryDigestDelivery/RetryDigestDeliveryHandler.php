<?php

declare(strict_types=1);

namespace App\LifeEvents\Application\Command\RetryDigestDelivery;

use App\Communications\Application\Contract\DeliveryReader;
use App\Communications\Application\Contract\EmailDeliveries;
use App\LifeEvents\Application\Command\QueueDailyDigest\QueueDailyDigestHandler;
use App\LifeEvents\Domain\DigestOutcome;
use App\LifeEvents\Domain\Repository\DigestRepository;
use App\LifeEvents\Domain\Repository\LifeEventRepository;
use App\Shared\Application\CommandHandler;
use Psr\Clock\ClockInterface;

/**
 * Asks Communications to send again an email it reports as definitely failed. A send whose outcome is uncertain is
 * never retried here: it may already have arrived, and a duplicate digest is worse than a late one.
 */
final readonly class RetryDigestDeliveryHandler implements CommandHandler
{
    public function __construct(
        private DigestRepository $digests,
        private DeliveryReader $deliveryReader,
        private EmailDeliveries $deliveries,
        private LifeEventRepository $events,
        private ClockInterface $clock,
    ) {
    }

    public function handle(RetryDigestDeliveryCommand $c): void
    {
        $digest = $this->digests->findByIdForUpdate($c->digestId);
        if (null === $digest || DigestOutcome::Queued !== $digest->outcome || null === $digest->deliveryId || !$digest->canRetryDelivery()) {
            return;
        }
        $summary = $this->deliveryReader->summaries([$digest->id])[$digest->id] ?? null;
        if (null === $summary || 'FAILED' !== $summary->status) {
            return;
        }
        $now = $this->clock->now();
        $this->digests->save($digest->retriedDelivery($now));
        $this->deliveries->retry(QueueDailyDigestHandler::SYSTEM_ACTOR, $summary->id, $summary->version, 'Automatic retry of the daily digest after a failed send.');
        $this->events->audit(null, 'life_event_digest.retried', $digest->id, $now);
    }
}
