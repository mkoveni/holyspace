<?php

declare(strict_types=1);

namespace App\LifeEvents\Application\Command\QueueDailyDigest;

use App\Communications\Application\Contract\DeliverySnapshot;
use App\Communications\Application\Contract\EmailDeliveries;
use App\IdentityAccess\Application\Contract\AccountReader;
use App\IdentityAccess\Application\Contract\ResponsibleAccountDirectory;
use App\LifeEvents\Application\Contract\SettingsReader;
use App\LifeEvents\Application\Digest\DigestContent;
use App\LifeEvents\Application\Digest\DigestPlanner;
use App\LifeEvents\Application\Occurrences;
use App\LifeEvents\Application\Period;
use App\LifeEvents\Domain\DailyDigest;
use App\LifeEvents\Domain\DigestOutcome;
use App\LifeEvents\Domain\Repository\DigestRepository;
use App\LifeEvents\Domain\Repository\LifeEventRepository;
use App\Shared\Application\CommandHandler;
use App\Shared\Application\IdGenerator;
use LogicException;
use Psr\Clock\ClockInterface;

/**
 * Builds the email from what this recipient may see right now, then queues it through Communications. The day is
 * reserved first, so a second run or worker finds it taken. Any failure rolls everything back; the caller records it.
 */
final readonly class QueueDailyDigestHandler implements CommandHandler
{
    /** Recorded as the approver of a system-queued digest: no signed-in account sends it (not an account id). */
    public const string SYSTEM_ACTOR = '00000000-0000-0000-0000-0000000000a2';
    public const string SOURCE = 'life-events';

    public function __construct(
        private DigestRepository $digests,
        private SettingsReader $settings,
        private Occurrences $occurrences,
        private ResponsibleAccountDirectory $accounts,
        private AccountReader $accountReader,
        private EmailDeliveries $deliveries,
        private LifeEventRepository $events,
        private IdGenerator $ids,
        private ClockInterface $clock,
    ) {
    }

    public function handle(QueueDailyDigestCommand $c): void
    {
        $schedule = $this->settings->digest();
        if (!$schedule->enabled) {
            return;
        }
        $now = $this->clock->now();
        if (!$this->digests->claim($this->ids->uuid(), $c->date, $c->accountId, $now)) {
            $existing = $this->digests->findForUpdate($c->date, $c->accountId);
            // Anything already decided stays decided; only a failed attempt that still has tries left goes again.
            if (null === $existing || DigestOutcome::QueueFailed !== $existing->outcome || !$existing->canRetry()) {
                return;
            }
        }
        $digest = $this->digests->findForUpdate($c->date, $c->accountId) ?? throw new LogicException('The reserved digest is missing.');

        if (!$this->accounts->eligible($c->accountId, DigestPlanner::PERMISSION) || !$this->accounts->eligible($c->accountId, 'life_events.read')) {
            $this->finish($digest->skipped(DigestOutcome::SkippedNoAccess, 0, $now));

            return;
        }
        $email = trim($this->accountReader->find($c->accountId)->email ?? '');
        if ('' === $email) {
            $this->finish($digest->skipped(DigestOutcome::SkippedNoEmail, 0, $now));

            return;
        }
        $items = $this->occurrences->in(Period::day($c->date), $c->date, null, $this->accounts->eligible($c->accountId, 'life_events.notes.read'));
        if ([] === $items && !$schedule->sendEmpty) {
            $this->finish($digest->skipped(DigestOutcome::SkippedEmpty, 0, $now));

            return;
        }
        $content = DigestContent::for($c->date, $items);
        $deliveryId = $this->ids->uuid();
        $hash = hash('sha256', implode("\n", [$digest->id, $c->accountId, $email, $content->subject, $content->html]));
        // Recorded before queueing so the delivery eligibility check finds the digest it is judging.
        $this->digests->save($digest->queued($deliveryId, $hash, \count($items), $now));
        $this->deliveries->queue(self::SOURCE, new DeliverySnapshot(
            $deliveryId,
            $digest->id,
            null,
            null,
            $email,
            $content->subject,
            $content->html,
            $hash,
            self::SYSTEM_ACTOR,
            $now,
            $now,
            'QUEUED',
            0,
            '<'.$deliveryId.'@onechurch.delivery>',
            null,
            null,
            null,
            '',
            false,
            0,
            'text/html',
        ));
        $this->events->audit(null, 'life_event_digest.queued', $digest->id, $now);
    }

    private function finish(DailyDigest $digest): void
    {
        $this->digests->save($digest);
        $this->events->audit(null, 'life_event_digest.'.strtolower($digest->outcome->value), $digest->id, $digest->revision->timeline->updatedAt);
    }
}
