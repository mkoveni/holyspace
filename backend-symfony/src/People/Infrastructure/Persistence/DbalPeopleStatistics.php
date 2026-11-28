<?php

declare(strict_types=1);

namespace App\People\Infrastructure\Persistence;

use App\People\Application\Contract\PeopleStatistics;
use App\Shared\Infrastructure\Persistence\Timestamps;
use DateTimeImmutable;
use Doctrine\DBAL\Connection;

final readonly class DbalPeopleStatistics implements PeopleStatistics
{
    private const string COUNTED = "archived_at IS NULL AND life_status <> 'DECEASED'";

    public function __construct(private Connection $connection)
    {
    }

    public function activeMembers(): int
    {
        return (int) $this->connection->fetchOne("SELECT count(*) FROM people_persons WHERE membership_type = 'ACTIVE_MEMBER' AND ".self::COUNTED);
    }

    public function registeredBetween(DateTimeImmutable $from, DateTimeImmutable $until): int
    {
        return (int) $this->connection->fetchOne(
            'SELECT count(*) FROM people_persons WHERE created_at >= :from AND created_at < :until AND '.self::COUNTED,
            ['from' => Timestamps::toDatabase($from), 'until' => Timestamps::toDatabase($until)],
        );
    }
}
