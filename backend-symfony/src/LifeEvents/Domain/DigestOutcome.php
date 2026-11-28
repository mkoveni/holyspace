<?php

declare(strict_types=1);

namespace App\LifeEvents\Domain;

/** What became of one recipient's email for one day. The email's own delivery status lives in Communications. */
enum DigestOutcome: string
{
    case Queued = 'QUEUED';
    case SkippedEmpty = 'SKIPPED_EMPTY';
    case SkippedNoAccess = 'SKIPPED_NO_ACCESS';
    case SkippedNoEmail = 'SKIPPED_NO_EMAIL';
    /** Also the placeholder while a run is working, which only becomes visible if that run could not finish. */
    case QueueFailed = 'QUEUE_FAILED';
}
