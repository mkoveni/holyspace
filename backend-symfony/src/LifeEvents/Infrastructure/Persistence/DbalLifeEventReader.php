<?php

declare(strict_types=1);

namespace App\LifeEvents\Infrastructure\Persistence;

use App\LifeEvents\Application\Contract\LifeEventReader;
use App\LifeEvents\Application\Contract\LifeEventRow;
use App\LifeEvents\Application\Contract\TypeView;
use App\LifeEvents\Domain\EventDate;
use App\LifeEvents\Domain\LifeEventStatus;
use App\LifeEvents\Domain\Visibility;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;

final readonly class DbalLifeEventReader implements LifeEventReader
{
    private const string SELECT = 'SELECT e.*, t.label AS type_label FROM life_events e JOIN life_event_types t ON t.code = e.type_code';

    public function __construct(private Connection $connection)
    {
    }

    public function get(string $id, bool $includeRestricted): ?LifeEventRow
    {
        $rows = $this->rows(self::SELECT.' WHERE e.id = :id'.$this->visibility($includeRestricted), ['id' => $id]);

        return $rows[0] ?? null;
    }

    public function recurringInMonths(array $months, ?string $typeCode, bool $includeRestricted): array
    {
        if ([] === $months) {
            return [];
        }
        $sql = self::SELECT." WHERE e.status = 'ACTIVE' AND t.active AND t.recurs_annually AND t.shown_in_calendar AND e.event_month IN (:months)";
        $params = ['months' => $months];
        $types = ['months' => ArrayParameterType::INTEGER];
        if (null !== $typeCode) {
            $sql .= ' AND e.type_code = :type';
            $params['type'] = strtoupper($typeCode);
        }

        return $this->rows($sql.$this->visibility($includeRestricted).' ORDER BY e.event_month, e.event_day, e.id', $params, $types);
    }

    public function forPerson(string $personId, bool $includeRestricted): array
    {
        return $this->rows(
            self::SELECT.' WHERE e.id IN (SELECT event_id FROM life_event_participants WHERE person_id = :person)'.$this->visibility($includeRestricted).' ORDER BY e.event_month, e.event_day, e.id',
            ['person' => $personId],
        );
    }

    public function types(): array
    {
        return array_map(static fn (array $r): TypeView => new TypeView(
            (string) $r['code'],
            (string) $r['label'],
            (bool) $r['recurs_annually'],
            (int) $r['min_participants'],
            (int) $r['max_participants'],
            (bool) $r['shown_in_calendar'],
        ), $this->connection->fetchAllAssociative('SELECT * FROM life_event_types WHERE active ORDER BY sort_order, code'));
    }

    public function search(?string $typeCode, ?string $status, bool $includeRestricted, int $limit, int $offset): array
    {
        [$where, $params] = $this->filter($typeCode, $status, $includeRestricted);

        return $this->rows(self::SELECT.$where.' ORDER BY e.updated_at DESC, e.id LIMIT '.$limit.' OFFSET '.$offset, $params);
    }

    public function count(?string $typeCode, ?string $status, bool $includeRestricted): int
    {
        [$where, $params] = $this->filter($typeCode, $status, $includeRestricted);

        return (int) $this->connection->fetchOne('SELECT count(*) FROM life_events e'.$where, $params);
    }

    /** @return array{string, array<string, string>} */
    private function filter(?string $typeCode, ?string $status, bool $includeRestricted): array
    {
        $where = ' WHERE TRUE'.$this->visibility($includeRestricted);
        $params = [];
        if (null !== $typeCode) {
            $where .= ' AND e.type_code = :type';
            $params['type'] = strtoupper($typeCode);
        }
        if (null !== $status) {
            $where .= ' AND e.status = :status';
            $params['status'] = strtoupper($status);
        }

        return [$where, $params];
    }

    private function visibility(bool $includeRestricted): string
    {
        return $includeRestricted ? '' : " AND e.visibility = 'STAFF'";
    }

    /**
     * @param array<string, mixed>              $params
     * @param array<string, ArrayParameterType> $types
     *
     * @return list<LifeEventRow>
     */
    private function rows(string $sql, array $params, array $types = []): array
    {
        $rows = $this->connection->fetchAllAssociative($sql, $params, $types);
        if ([] === $rows) {
            return [];
        }
        $participants = [];
        $found = $this->connection->fetchAllAssociative(
            'SELECT event_id, person_id, role FROM life_event_participants WHERE event_id IN (:ids) ORDER BY role DESC, person_id',
            ['ids' => array_map(static fn (array $r): string => (string) $r['id'], $rows)],
            ['ids' => ArrayParameterType::STRING],
        );
        foreach ($found as $p) {
            $participants[(string) $p['event_id']][(string) $p['person_id']] = (string) $p['role'];
        }

        return array_map(static fn (array $r): LifeEventRow => new LifeEventRow(
            (string) $r['id'],
            (string) $r['type_code'],
            (string) $r['type_label'],
            EventDate::of((int) $r['event_month'], (int) $r['event_day'], null === $r['event_year'] ? null : (int) $r['event_year']),
            $participants[(string) $r['id']] ?? [],
            (string) $r['description'],
            (string) $r['notes'],
            Visibility::from((string) $r['visibility']),
            LifeEventStatus::from((string) $r['status']),
            (int) $r['version'],
        ), $rows);
    }
}
