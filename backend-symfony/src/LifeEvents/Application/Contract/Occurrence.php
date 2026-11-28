<?php

declare(strict_types=1);

namespace App\LifeEvents\Application\Contract;

use App\Shared\Domain\CalendarDate;

/** One yearly observance of a life event, on the day it is observed in the requested year. */
final readonly class Occurrence
{
    /** @param list<PersonName> $people */
    public function __construct(
        public string $eventId,
        public string $typeCode,
        public string $typeLabel,
        public CalendarDate $on,
        public bool $isToday,
        public ?int $years,
        public array $people,
        public string $description,
    ) {
    }
}
