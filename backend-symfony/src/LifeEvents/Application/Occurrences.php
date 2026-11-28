<?php

declare(strict_types=1);

namespace App\LifeEvents\Application;

use App\LifeEvents\Application\Contract\LifeEventReader;
use App\LifeEvents\Application\Contract\Occurrence;
use App\LifeEvents\Application\Contract\PersonName;
use App\People\Application\Contract\PersonDirectory;
use App\Shared\Domain\CalendarDate;

/**
 * Turns stored recurring events into the days they are observed in a period, in church time.
 * Deceased and archived people are left out, and nothing here reads a clock: the caller passes "today".
 */
final readonly class Occurrences
{
    public function __construct(private LifeEventReader $events, private PersonDirectory $people)
    {
    }

    /** @return list<Occurrence> chronological, then by label */
    public function in(Period $period, CalendarDate $today, ?string $typeCode, bool $includeRestricted): array
    {
        $rows = $this->events->recurringInMonths($period->months(), $typeCode, $includeRestricted);
        $ids = [];
        foreach ($rows as $row) {
            foreach (array_keys($row->participants) as $id) {
                $ids[$id] = true;
            }
        }
        $entries = [];
        foreach ($this->people->getAll(array_keys($ids)) as $entry) {
            $entries[$entry->id] = $entry;
        }

        $found = [];
        foreach ($rows as $row) {
            $people = [];
            foreach (array_keys($row->participants) as $id) {
                $entry = $entries[$id] ?? null;
                if (null !== $entry && $entry->available) {
                    $people[] = new PersonName($entry->id, $entry->name);
                }
            }
            if ([] === $people) {
                continue;
            }
            foreach ($period->years() as $year) {
                $on = CalendarDate::of($year, $row->date->month, $row->date->observedDay($year));
                if (!$period->contains($on)) {
                    continue;
                }
                $found[] = new Occurrence(
                    $row->id,
                    $row->typeCode,
                    $row->typeLabel,
                    $on,
                    $on->equals($today),
                    null === $row->date->year ? null : $year - $row->date->year,
                    $people,
                    $row->description,
                );
            }
        }
        usort($found, static fn (Occurrence $a, Occurrence $b): int => [$a->on->iso(), $a->typeLabel, $a->people[0]->name] <=> [$b->on->iso(), $b->typeLabel, $b->people[0]->name]);

        return $found;
    }
}
