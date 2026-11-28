<?php

declare(strict_types=1);

namespace App\LifeEvents\Application\Command\QueueDailyDigest;

use App\Shared\Application\Command;
use App\Shared\Domain\CalendarDate;

/**
 * Prepares and queues one recipient's email for one local day. Raised by the scheduled run, never by a person.
 *
 * @implements Command<null>
 */
final readonly class QueueDailyDigestCommand implements Command
{
    public function __construct(public CalendarDate $date, public string $accountId)
    {
    }
}
