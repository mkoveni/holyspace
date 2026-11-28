<?php

declare(strict_types=1);

namespace App\People\Application;

use App\People\Application\Contract\BirthDateChangeListener;
use App\Shared\Domain\CalendarDate;
use DateTimeImmutable;

/** Tells every listener about a real change of a date of birth, and stays silent when nothing changed. */
final readonly class BirthDateChanges
{
    /** @param iterable<BirthDateChangeListener> $listeners */
    public function __construct(private iterable $listeners)
    {
    }

    public function announce(string $actorId, string $personId, ?CalendarDate $before, ?CalendarDate $after, DateTimeImmutable $now): void
    {
        if (self::same($before, $after)) {
            return;
        }
        foreach ($this->listeners as $listener) {
            $listener->changed($actorId, $personId, $before, $after, $now);
        }
    }

    private static function same(?CalendarDate $a, ?CalendarDate $b): bool
    {
        return null === $a || null === $b ? $a === $b : $a->equals($b);
    }
}
