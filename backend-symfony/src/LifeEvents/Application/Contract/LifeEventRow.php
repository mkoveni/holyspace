<?php

declare(strict_types=1);

namespace App\LifeEvents\Application\Contract;

use App\LifeEvents\Domain\EventDate;
use App\LifeEvents\Domain\LifeEventStatus;
use App\LifeEvents\Domain\Visibility;

/** A stored life event as the read side sees it; person names are attached by the query handlers. */
final readonly class LifeEventRow
{
    /** @param array<string, string> $participants person id => role */
    public function __construct(
        public string $id,
        public string $typeCode,
        public string $typeLabel,
        public EventDate $date,
        public array $participants,
        public string $description,
        public string $notes,
        public Visibility $visibility,
        public LifeEventStatus $status,
        public int $version,
    ) {
    }
}
