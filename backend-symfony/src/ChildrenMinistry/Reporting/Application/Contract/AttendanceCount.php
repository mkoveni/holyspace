<?php

declare(strict_types=1);

namespace App\ChildrenMinistry\Reporting\Application\Contract;

/** Check-ins in a period: every visit, and how many different children made them. */
final readonly class AttendanceCount
{
    public function __construct(public int $visits, public int $children)
    {
    }
}
