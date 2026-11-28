<?php

declare(strict_types=1);

namespace App\LifeEvents\Application\Command\RecordDigestFailure;

use App\LifeEvents\Domain\Repository\DigestRepository;
use App\LifeEvents\Domain\Repository\LifeEventRepository;
use App\Shared\Application\CommandHandler;
use App\Shared\Application\IdGenerator;
use Psr\Clock\ClockInterface;

/** Runs in its own transaction after a failed one rolled back, so operators can see that a recipient's email did not queue. */
final readonly class RecordDigestFailureHandler implements CommandHandler
{
    public function __construct(private DigestRepository $digests, private LifeEventRepository $events, private IdGenerator $ids, private ClockInterface $clock)
    {
    }

    public function handle(RecordDigestFailureCommand $c): void
    {
        $now = $this->clock->now();
        $id = $this->ids->uuid();
        $this->digests->recordFailure($id, $c->date, $c->accountId, $c->errorCode, $now);
        $this->events->audit(null, 'life_event_digest.queue_failed', $c->accountId, $now);
    }
}
