<?php

declare(strict_types=1);

namespace App\Events\Application\Contract;

/**
 * Follows an occurrence being cancelled (for example paid admission that can no longer be honoured). Runs inside the cancel
 * transaction after the occurrence is locked, so implementations respect the occurrence-first lock order.
 */
interface OccurrenceCancellationListener
{
    public function cancelled(string $occurrenceId): void;
}
