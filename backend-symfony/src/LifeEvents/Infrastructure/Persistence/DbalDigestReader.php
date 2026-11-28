<?php

declare(strict_types=1);

namespace App\LifeEvents\Infrastructure\Persistence;

use App\LifeEvents\Application\Contract\DigestReader;
use App\LifeEvents\Application\Contract\DigestRow;
use App\LifeEvents\Domain\DigestOutcome;
use App\Shared\Domain\CalendarDate;
use App\Shared\Infrastructure\Persistence\Timestamps;
use Doctrine\DBAL\Connection;

final readonly class DbalDigestReader implements DigestReader
{
    public function __construct(private Connection $connection)
    {
    }

    public function forDate(CalendarDate $date): array
    {
        $rows = $this->connection->fetchAllAssociative('SELECT * FROM life_event_digests WHERE local_date = :date ORDER BY updated_at DESC, id', ['date' => $date->iso()]);

        return array_map(static fn (array $r): DigestRow => new DigestRow(
            (string) $r['id'],
            CalendarDate::parse((string) $r['local_date']),
            (string) $r['account_id'],
            DigestOutcome::from((string) $r['outcome']),
            (int) $r['event_count'],
            null === $r['delivery_id'] ? null : (string) $r['delivery_id'],
            (int) $r['send_attempts'],
            (string) $r['error_code'],
            Timestamps::fromDatabase((string) $r['updated_at']),
        ), $rows);
    }
}
