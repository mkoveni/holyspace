<?php

declare(strict_types=1);

namespace App\LifeEvents\Domain\Repository;

use App\LifeEvents\Domain\LifeEvent;
use App\LifeEvents\Domain\LifeEventType;
use DateTimeImmutable;

/** Aggregates for commands. Lock order: the people involved (sorted by id), then the event row. */
interface LifeEventRepository
{
    public function type(string $code): ?LifeEventType;

    public function findForUpdate(string $id): ?LifeEvent;

    /** The person's active event of a one-per-person type, locked, if any. */
    public function findActiveForPerson(string $typeCode, string $personId): ?LifeEvent;

    public function insert(LifeEvent $event): void;

    /** @throws \App\LifeEvents\Domain\LifeEventException conflict when the stored version moved on */
    public function save(LifeEvent $event): void;

    public function audit(?string $actorId, string $action, string $target, DateTimeImmutable $at): void;
}
