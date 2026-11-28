<?php

declare(strict_types=1);

namespace App\LifeEvents\Application\Contract;

use App\Shared\Domain\CalendarDate;

interface DigestReader
{
    /** @return list<DigestRow> the day's rows, newest change first */
    public function forDate(CalendarDate $date): array;
}
