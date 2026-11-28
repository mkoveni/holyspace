<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Persistence;

use App\Shared\Application\ChurchTimeZones;
use DateTimeImmutable;
use Doctrine\DBAL\Connection;

/** Not cached: the worker runs for days and must see a change made through the API at once. */
final readonly class DbalChurchTimeZones implements ChurchTimeZones
{
    public function __construct(private Connection $connection)
    {
    }

    public function chosen(): ?string
    {
        $zone = $this->connection->fetchOne('SELECT time_zone FROM church_settings WHERE id = 1');

        return \is_string($zone) && '' !== $zone ? $zone : null;
    }

    public function choose(string $zone, string $actorId, DateTimeImmutable $now): void
    {
        $this->connection->executeStatement(
            'INSERT INTO church_settings (id, time_zone, updated_by, updated_at) VALUES (1, :zone, :by, :at)
             ON CONFLICT (id) DO UPDATE SET time_zone = EXCLUDED.time_zone, updated_by = EXCLUDED.updated_by, updated_at = EXCLUDED.updated_at',
            ['zone' => $zone, 'by' => $actorId, 'at' => Timestamps::toDatabase($now)],
        );
    }
}
