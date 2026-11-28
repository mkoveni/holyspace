<?php

declare(strict_types=1);

namespace App\LifeEvents\Infrastructure\Persistence;

use App\LifeEvents\Domain\DailyDigest;
use App\LifeEvents\Domain\DigestOutcome;
use App\LifeEvents\Domain\LifeEventException;
use App\LifeEvents\Domain\Repository\DigestRepository;
use App\Shared\Domain\CalendarDate;
use App\Shared\Domain\Revision;
use App\Shared\Infrastructure\Persistence\Timestamps;
use DateTimeImmutable;
use Doctrine\DBAL\Connection;

final readonly class DbalDigestStore implements DigestRepository
{
    public function __construct(private Connection $connection)
    {
    }

    public function claim(string $id, CalendarDate $date, string $accountId, DateTimeImmutable $now): bool
    {
        $stamp = Timestamps::toDatabase($now);

        return 1 === $this->connection->executeStatement(
            "INSERT INTO life_event_digests (id, local_date, account_id, outcome, created_at, updated_at)
             VALUES (:id, :date, :account, 'QUEUE_FAILED', :now, :now)
             ON CONFLICT (local_date, account_id) DO NOTHING",
            ['id' => $id, 'date' => $date->iso(), 'account' => $accountId, 'now' => $stamp],
        );
    }

    public function findForUpdate(CalendarDate $date, string $accountId): ?DailyDigest
    {
        return $this->load('local_date = :date AND account_id = :account FOR UPDATE', ['date' => $date->iso(), 'account' => $accountId]);
    }

    public function findByIdForUpdate(string $id): ?DailyDigest
    {
        return $this->load('id = :id FOR UPDATE', ['id' => $id]);
    }

    public function findByDelivery(string $deliveryId): ?DailyDigest
    {
        return $this->load('delivery_id = :delivery', ['delivery' => $deliveryId]);
    }

    public function save(DailyDigest $digest): void
    {
        $changed = $this->connection->executeStatement(
            'UPDATE life_event_digests SET outcome = :outcome, event_count = :count, delivery_id = :delivery, review_hash = :hash,
                send_attempts = :attempts, error_code = :error, updated_at = :updated, version = :version
             WHERE id = :id AND version = :previous',
            [
                'outcome' => $digest->outcome->value,
                'count' => $digest->eventCount,
                'delivery' => $digest->deliveryId,
                'hash' => $digest->reviewHash,
                'attempts' => $digest->sendAttempts,
                'error' => $digest->errorCode,
                'updated' => Timestamps::toDatabase($digest->revision->timeline->updatedAt),
                'version' => $digest->revision->version,
                'previous' => $digest->revision->previousVersion(),
                'id' => $digest->id,
            ],
        );
        if (1 !== $changed) {
            throw LifeEventException::conflict('The digest changed while it was being prepared.');
        }
    }

    public function recordFailure(string $id, CalendarDate $date, string $accountId, string $errorCode, DateTimeImmutable $now): void
    {
        $stamp = Timestamps::toDatabase($now);
        $this->connection->executeStatement(
            "INSERT INTO life_event_digests (id, local_date, account_id, outcome, send_attempts, error_code, created_at, updated_at)
             VALUES (:id, :date, :account, 'QUEUE_FAILED', 1, :error, :now, :now)
             ON CONFLICT (local_date, account_id) DO UPDATE
                SET send_attempts = life_event_digests.send_attempts + 1, error_code = EXCLUDED.error_code,
                    updated_at = EXCLUDED.updated_at, version = life_event_digests.version + 1
                WHERE life_event_digests.outcome = 'QUEUE_FAILED'",
            ['id' => $id, 'date' => $date->iso(), 'account' => $accountId, 'error' => substr($errorCode, 0, 40), 'now' => $stamp],
        );
    }

    /** @param array<string, string> $params */
    private function load(string $where, array $params): ?DailyDigest
    {
        $row = $this->connection->fetchAssociative('SELECT * FROM life_event_digests WHERE '.$where, $params);
        if (false === $row) {
            return null;
        }

        return DailyDigest::reconstitute(
            (string) $row['id'],
            CalendarDate::parse((string) $row['local_date']),
            (string) $row['account_id'],
            DigestOutcome::from((string) $row['outcome']),
            (int) $row['event_count'],
            null === $row['delivery_id'] ? null : (string) $row['delivery_id'],
            null === $row['review_hash'] ? null : (string) $row['review_hash'],
            (int) $row['send_attempts'],
            (string) $row['error_code'],
            Revision::reconstitute((int) $row['version'], Timestamps::fromDatabase((string) $row['created_at']), Timestamps::fromDatabase((string) $row['updated_at'])),
        );
    }
}
