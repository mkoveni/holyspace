<?php

declare(strict_types=1);

namespace App\LifeEvents\Infrastructure\Persistence;

use App\LifeEvents\Domain\EventDate;
use App\LifeEvents\Domain\LifeEvent;
use App\LifeEvents\Domain\LifeEventException;
use App\LifeEvents\Domain\LifeEventStatus;
use App\LifeEvents\Domain\LifeEventType;
use App\LifeEvents\Domain\ParticipantRole;
use App\LifeEvents\Domain\Repository\LifeEventRepository;
use App\LifeEvents\Domain\Visibility;
use App\Shared\Domain\Revision;
use App\Shared\Infrastructure\Persistence\DbalAuditTable;
use App\Shared\Infrastructure\Persistence\Timestamps;
use DateTimeImmutable;
use Doctrine\DBAL\Connection;

final readonly class DbalLifeEventStore implements LifeEventRepository
{
    public function __construct(private Connection $connection)
    {
    }

    public function type(string $code): ?LifeEventType
    {
        $row = $this->connection->fetchAssociative('SELECT * FROM life_event_types WHERE code = :code', ['code' => strtoupper($code)]);

        return false === $row ? null : new LifeEventType(
            (string) $row['code'],
            (string) $row['label'],
            (bool) $row['recurs_annually'],
            (int) $row['min_participants'],
            (int) $row['max_participants'],
            (bool) $row['one_per_person'],
            (bool) $row['shown_in_calendar'],
            (bool) $row['is_system'],
            (bool) $row['active'],
            (int) $row['sort_order'],
            Revision::reconstitute((int) $row['version'], Timestamps::fromDatabase((string) $row['created_at']), Timestamps::fromDatabase((string) $row['updated_at'])),
        );
    }

    public function findForUpdate(string $id): ?LifeEvent
    {
        $row = $this->connection->fetchAssociative('SELECT * FROM life_events WHERE id = :id FOR UPDATE', ['id' => $id]);

        return false === $row ? null : $this->hydrate($row);
    }

    public function findActiveForPerson(string $typeCode, string $personId): ?LifeEvent
    {
        $row = $this->connection->fetchAssociative(
            "SELECT e.* FROM life_events e JOIN life_event_participants p ON p.event_id = e.id
             WHERE e.type_code = :type AND p.person_id = :person AND e.status = 'ACTIVE' FOR UPDATE OF e",
            ['type' => $typeCode, 'person' => $personId],
        );

        return false === $row ? null : $this->hydrate($row);
    }

    public function insert(LifeEvent $event): void
    {
        $this->connection->insert('life_events', [
            'id' => $event->id,
            'type_code' => $event->typeCode,
            'event_month' => $event->date->month,
            'event_day' => $event->date->day,
            'event_year' => $event->date->year,
            'description' => $event->description,
            'notes' => $event->notes,
            'visibility' => $event->visibility->value,
            'status' => $event->status->value,
            'created_by' => $event->createdBy,
            'created_at' => Timestamps::toDatabase($event->revision->timeline->createdAt),
            'updated_at' => Timestamps::toDatabase($event->revision->timeline->updatedAt),
            'version' => $event->revision->version,
        ]);
        $this->replaceParticipants($event);
    }

    public function save(LifeEvent $event): void
    {
        $changed = $this->connection->executeStatement(
            'UPDATE life_events SET event_month = :month, event_day = :day, event_year = :year, description = :description, notes = :notes,
                visibility = :visibility, status = :status, updated_at = :updated, version = :version
             WHERE id = :id AND version = :previous',
            [
                'month' => $event->date->month,
                'day' => $event->date->day,
                'year' => $event->date->year,
                'description' => $event->description,
                'notes' => $event->notes,
                'visibility' => $event->visibility->value,
                'status' => $event->status->value,
                'updated' => Timestamps::toDatabase($event->revision->timeline->updatedAt),
                'version' => $event->revision->version,
                'previous' => $event->revision->previousVersion(),
                'id' => $event->id,
            ],
        );
        if (1 !== $changed) {
            throw LifeEventException::conflict('The life event changed. Refresh before trying again.');
        }
        $this->replaceParticipants($event);
    }

    public function audit(?string $actorId, string $action, string $target, DateTimeImmutable $at): void
    {
        (new DbalAuditTable($this->connection, 'life_events_audit'))->append($actorId, $action, $target, $at);
    }

    private function replaceParticipants(LifeEvent $event): void
    {
        $this->connection->delete('life_event_participants', ['event_id' => $event->id]);
        foreach ($event->participants as $personId => $role) {
            $this->connection->insert('life_event_participants', ['event_id' => $event->id, 'person_id' => $personId, 'role' => $role->value]);
        }
    }

    /** @param array<string, mixed> $row */
    private function hydrate(array $row): LifeEvent
    {
        $participants = [];
        foreach ($this->connection->fetchAllAssociative('SELECT person_id, role FROM life_event_participants WHERE event_id = :id ORDER BY role DESC, person_id', ['id' => $row['id']]) as $p) {
            $participants[(string) $p['person_id']] = ParticipantRole::from((string) $p['role']);
        }

        return LifeEvent::reconstitute(
            (string) $row['id'],
            (string) $row['type_code'],
            EventDate::of((int) $row['event_month'], (int) $row['event_day'], null === $row['event_year'] ? null : (int) $row['event_year']),
            $participants,
            (string) $row['description'],
            (string) $row['notes'],
            Visibility::from((string) $row['visibility']),
            LifeEventStatus::from((string) $row['status']),
            null === $row['created_by'] ? null : (string) $row['created_by'],
            Revision::reconstitute((int) $row['version'], Timestamps::fromDatabase((string) $row['created_at']), Timestamps::fromDatabase((string) $row['updated_at'])),
        );
    }
}
