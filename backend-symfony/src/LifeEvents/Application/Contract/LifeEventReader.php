<?php

declare(strict_types=1);

namespace App\LifeEvents\Application\Contract;

/** Read-only life event queries. Filtering by visibility happens here, so no caller can forget it. */
interface LifeEventReader
{
    public function get(string $id, bool $includeRestricted): ?LifeEventRow;

    /**
     * Active events of calendar types that recur every year and fall in any of the months.
     *
     * @param list<int> $months
     *
     * @return list<LifeEventRow>
     */
    public function recurringInMonths(array $months, ?string $typeCode, bool $includeRestricted): array;

    /** @return list<LifeEventRow> every event of a person, archived ones included, newest first */
    public function forPerson(string $personId, bool $includeRestricted): array;

    /**
     * Every event, newest change first, for the records page.
     *
     * @param ?string $status ACTIVE or ARCHIVED, or null for both
     *
     * @return list<LifeEventRow>
     */
    public function search(?string $typeCode, ?string $status, bool $includeRestricted, int $limit, int $offset): array;

    public function count(?string $typeCode, ?string $status, bool $includeRestricted): int;

    /** @return list<TypeView> the types staff can record now, in display order */
    public function types(): array;
}
