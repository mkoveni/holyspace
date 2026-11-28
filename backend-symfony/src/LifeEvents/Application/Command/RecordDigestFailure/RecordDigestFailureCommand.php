<?php

declare(strict_types=1);

namespace App\LifeEvents\Application\Command\RecordDigestFailure;

use App\Shared\Application\Command;
use App\Shared\Domain\CalendarDate;

/** @implements Command<null> */
final readonly class RecordDigestFailureCommand implements Command
{
    public function __construct(public CalendarDate $date, public string $accountId, public string $errorCode)
    {
    }
}
