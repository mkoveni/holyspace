<?php

declare(strict_types=1);

namespace App\ChildrenMinistry\Reporting\Application\Contract;

use DateTimeImmutable;

interface AttendanceCounts
{
    public function between(DateTimeImmutable $from, DateTimeImmutable $until): AttendanceCount;
}
