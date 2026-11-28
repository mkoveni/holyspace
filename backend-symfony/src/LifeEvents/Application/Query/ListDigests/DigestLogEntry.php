<?php

declare(strict_types=1);

namespace App\LifeEvents\Application\Query\ListDigests;

use App\LifeEvents\Domain\DigestOutcome;
use DateTimeImmutable;

/** One recipient's email for the day, with the delivery status Communications reports. No address or message text. */
final readonly class DigestLogEntry
{
    public function __construct(
        public string $id,
        public string $accountId,
        public string $recipient,
        public DigestOutcome $outcome,
        public int $eventCount,
        public int $retries,
        public string $errorCode,
        public ?string $deliveryStatus,
        public ?int $deliveryAttempts,
        public ?string $deliveryError,
        public DateTimeImmutable $updatedAt,
    ) {
    }
}
