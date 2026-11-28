<?php

declare(strict_types=1);

namespace App\LifeEvents\Application\Contract;

final readonly class TypeView
{
    public function __construct(
        public string $code,
        public string $label,
        public bool $recursAnnually,
        public int $minParticipants,
        public int $maxParticipants,
        public bool $shownInCalendar,
    ) {
    }
}
