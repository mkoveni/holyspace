<?php

declare(strict_types=1);

namespace App\People\Application\Contract;

use App\Shared\Domain\CalendarDate;
use DateTimeImmutable;

/**
 * Told, inside the same transaction, when staff set, change or clear a person's date of birth in People.
 * Contexts that own birthdays (LifeEvents) keep their record in step. Not called for changes they make themselves.
 */
interface BirthDateChangeListener
{
    public function changed(string $actorId, string $personId, ?CalendarDate $before, ?CalendarDate $after, DateTimeImmutable $now): void;
}
