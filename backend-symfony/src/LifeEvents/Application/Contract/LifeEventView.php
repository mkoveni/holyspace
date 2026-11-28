<?php

declare(strict_types=1);

namespace App\LifeEvents\Application\Contract;

use App\LifeEvents\Domain\EventDate;
use App\LifeEvents\Domain\LifeEventStatus;
use App\LifeEvents\Domain\Visibility;

/** One life event with its people's names. Notes are empty unless the viewer may read them. */
final readonly class LifeEventView
{
    /** @param list<PersonName> $people the subject first */
    public function __construct(
        public string $id,
        public string $typeCode,
        public string $typeLabel,
        public EventDate $date,
        public array $people,
        public string $description,
        public ?string $notes,
        public Visibility $visibility,
        public LifeEventStatus $status,
        public int $version,
    ) {
    }
}
