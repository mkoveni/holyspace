<?php

declare(strict_types=1);

namespace App\LifeEvents\Application;

use App\LifeEvents\Application\Contract\LifeEventRow;
use App\LifeEvents\Application\Contract\LifeEventView;
use App\LifeEvents\Application\Contract\PersonName;
use App\People\Application\Contract\PersonDirectory;

/** Attaches names to stored events and withholds private notes from viewers who may not read them. */
final readonly class ViewBuilder
{
    public function __construct(private PersonDirectory $people, private LifeEventAccess $access)
    {
    }

    /**
     * @param list<LifeEventRow> $rows
     *
     * @return list<LifeEventView>
     */
    public function build(array $rows): array
    {
        $ids = [];
        foreach ($rows as $row) {
            foreach (array_keys($row->participants) as $id) {
                $ids[$id] = true;
            }
        }
        $names = [];
        foreach ($this->people->getAll(array_keys($ids)) as $entry) {
            $names[$entry->id] = $entry->name;
        }
        $notes = $this->access->canReadNotes();

        return array_map(fn (LifeEventRow $r): LifeEventView => new LifeEventView(
            $r->id,
            $r->typeCode,
            $r->typeLabel,
            $r->date,
            array_map(static fn (string $id): PersonName => new PersonName($id, $names[$id] ?? 'Unknown person'), array_keys($r->participants)),
            $r->description,
            $notes ? $r->notes : null,
            $r->visibility,
            $r->status,
            $r->version,
        ), $rows);
    }
}
