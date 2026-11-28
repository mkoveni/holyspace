<?php

declare(strict_types=1);

namespace App\Dashboard\Domain;

/** OK: a trustworthy number. STALE: a number exists but is probably incomplete. UNAVAILABLE: no number is shown. */
enum MetricStatus: string
{
    case Ok = 'OK';
    case Stale = 'STALE';
    case Unavailable = 'UNAVAILABLE';
}
