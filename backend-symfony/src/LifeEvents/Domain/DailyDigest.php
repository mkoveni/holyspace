<?php

declare(strict_types=1);

namespace App\LifeEvents\Domain;

use App\Shared\Domain\CalendarDate;
use App\Shared\Domain\Revision;
use DateTimeImmutable;

/** One recipient's daily email: the idempotency record that makes a second run or a second worker a no-op. */
final readonly class DailyDigest
{
    /**
     * Tries to queue the email, and total sends of a queued one (the first plus its retries; Communications allows the same
     * three), before an operator must step in.
     */
    public const int MAX_ATTEMPTS = 3;

    private function __construct(
        public string $id,
        public CalendarDate $date,
        public string $accountId,
        public DigestOutcome $outcome,
        public int $eventCount,
        public ?string $deliveryId,
        public ?string $reviewHash,
        public int $sendAttempts,
        public string $errorCode,
        public Revision $revision,
    ) {
    }

    public static function reconstitute(string $id, CalendarDate $date, string $accountId, DigestOutcome $outcome, int $eventCount, ?string $deliveryId, ?string $reviewHash, int $sendAttempts, string $errorCode, Revision $revision): self
    {
        return new self($id, $date, $accountId, $outcome, $eventCount, $deliveryId, $reviewHash, $sendAttempts, $errorCode, $revision);
    }

    public function queued(string $deliveryId, string $reviewHash, int $eventCount, DateTimeImmutable $now): self
    {
        return new self($this->id, $this->date, $this->accountId, DigestOutcome::Queued, $eventCount, $deliveryId, $reviewHash, $this->sendAttempts, '', $this->revision->advance($now));
    }

    public function skipped(DigestOutcome $why, int $eventCount, DateTimeImmutable $now): self
    {
        if (DigestOutcome::Queued === $why || DigestOutcome::QueueFailed === $why) {
            throw LifeEventException::invalid('A skipped digest needs a skip reason.');
        }

        return new self($this->id, $this->date, $this->accountId, $why, $eventCount, null, null, $this->sendAttempts, '', $this->revision->advance($now));
    }

    /** The email was queued and Communications reported a definite failure; the digest job asks it to send again. */
    public function retriedDelivery(DateTimeImmutable $now): self
    {
        return new self($this->id, $this->date, $this->accountId, $this->outcome, $this->eventCount, $this->deliveryId, $this->reviewHash, $this->sendAttempts + 1, $this->errorCode, $this->revision->advance($now));
    }

    /** Another try to queue a recipient's email that failed before it was queued. */
    public function canRetry(): bool
    {
        return $this->sendAttempts < self::MAX_ATTEMPTS;
    }

    /** Another automatic send of a queued email that failed: the first send plus two retries. */
    public function canRetryDelivery(): bool
    {
        return $this->sendAttempts < self::MAX_ATTEMPTS - 1;
    }
}
