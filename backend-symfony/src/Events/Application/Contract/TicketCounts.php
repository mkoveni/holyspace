<?php

declare(strict_types=1);

namespace App\Events\Application\Contract;

/** Public ticket attendance of one occurrence, kept apart from person registrations (a buyer is never a person). */
final readonly class TicketCounts
{
    public function __construct(public int $sold, public int $checkedIn, public int $void)
    {
    }

    public function any(): bool
    {
        return $this->sold + $this->void > 0;
    }
}
