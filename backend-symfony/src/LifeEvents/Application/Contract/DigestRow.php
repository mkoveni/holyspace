<?php

declare(strict_types=1);

namespace App\LifeEvents\Application\Contract;

use App\LifeEvents\Domain\DigestOutcome;
use App\Shared\Domain\CalendarDate;
use DateTimeImmutable;

final readonly class DigestRow
{
    public function __construct(
        public string $id,
        public CalendarDate $date,
        public string $accountId,
        public DigestOutcome $outcome,
        public int $eventCount,
        public ?string $deliveryId,
        public int $sendAttempts,
        public string $errorCode,
        public DateTimeImmutable $updatedAt,
    ) {
    }
}
