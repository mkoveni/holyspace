<?php

declare(strict_types=1);

namespace App\LifeEvents\Application\Digest;

use App\Shared\Domain\CalendarDate;

/** What one run should do: the local day, who still needs an email, and which queued emails failed and may be retried. */
final readonly class DigestPlan
{
    /**
     * @param list<string> $recipientIds   account ids with no email for the day yet (or whose queueing failed and may be tried again)
     * @param list<string> $retryDigestIds digests whose queued email Communications reports as definitely failed
     */
    public function __construct(public CalendarDate $date, public array $recipientIds, public array $retryDigestIds)
    {
    }

    public function isEmpty(): bool
    {
        return [] === $this->recipientIds && [] === $this->retryDigestIds;
    }
}
