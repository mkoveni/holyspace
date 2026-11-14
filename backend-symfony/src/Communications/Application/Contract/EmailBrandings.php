<?php

declare(strict_types=1);

namespace App\Communications\Application\Contract;

use App\Communications\Domain\EmailBranding;
use DateTimeImmutable;

/** Reads and replaces the one email branding shared by all outgoing HTML mail. */
interface EmailBrandings
{
    public function current(): EmailBranding;

    /** Replaces the branding when `$expectedVersion` is still current; false when it changed meanwhile. */
    public function replace(EmailBranding $branding, int $expectedVersion, string $actor, DateTimeImmutable $at): bool;
}
