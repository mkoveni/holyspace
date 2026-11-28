<?php

declare(strict_types=1);

namespace App\Events\Application\Contract;

/** Admissions to one occurrence that are not person registrations (a public buyer is never a person). */
final readonly class PublicAdmissionCounts
{
    public function __construct(public int $sold, public int $checkedIn, public int $void)
    {
    }

    public function any(): bool
    {
        return $this->sold + $this->void > 0;
    }
}
