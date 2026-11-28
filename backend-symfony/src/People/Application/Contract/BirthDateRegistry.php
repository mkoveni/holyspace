<?php

declare(strict_types=1);

namespace App\People\Application\Contract;

use App\Shared\Domain\CalendarDate;
use DateTimeImmutable;

/**
 * The one way another context writes a person's date of birth, which People still needs for age categories.
 * The caller holds the person lock (PersonDirectory::lock). Does not notify BirthDateChangeListener.
 */
interface BirthDateRegistry
{
    public function set(string $actorId, string $personId, ?CalendarDate $date, DateTimeImmutable $now): void;
}
