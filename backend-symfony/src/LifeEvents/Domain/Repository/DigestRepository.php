<?php

declare(strict_types=1);

namespace App\LifeEvents\Domain\Repository;

use App\LifeEvents\Domain\DailyDigest;
use App\Shared\Domain\CalendarDate;
use DateTimeImmutable;

interface DigestRepository
{
    /**
     * Reserves the recipient's day. A concurrent run waits for this transaction to finish, then gets false.
     * The reservation is the QUEUE_FAILED placeholder and only becomes visible if this transaction commits.
     */
    public function claim(string $id, CalendarDate $date, string $accountId, DateTimeImmutable $now): bool;

    public function findForUpdate(CalendarDate $date, string $accountId): ?DailyDigest;

    public function findByIdForUpdate(string $id): ?DailyDigest;

    /** The digest whose email has this delivery id, without locking, for the delivery eligibility check. */
    public function findByDelivery(string $deliveryId): ?DailyDigest;

    /** @throws \App\LifeEvents\Domain\LifeEventException conflict when the row changed under the lock */
    public function save(DailyDigest $digest): void;

    /** Counts a failed attempt to queue, in its own transaction so the failure stays visible after a rollback. */
    public function recordFailure(string $id, CalendarDate $date, string $accountId, string $errorCode, DateTimeImmutable $now): void;
}
