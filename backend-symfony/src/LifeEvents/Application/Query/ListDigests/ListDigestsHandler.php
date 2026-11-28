<?php

declare(strict_types=1);

namespace App\LifeEvents\Application\Query\ListDigests;

use App\Communications\Application\Contract\DeliveryReader;
use App\IdentityAccess\Application\Contract\AccountReader;
use App\LifeEvents\Application\Contract\DigestReader;
use App\LifeEvents\Application\Contract\DigestRow;
use App\LifeEvents\Application\LifeEventAccess;
use App\Shared\Application\ChurchCalendar;

/** The operator view: who got the day's email, who did not and why, and how each send ended. */
final readonly class ListDigestsHandler
{
    public function __construct(
        private LifeEventAccess $access,
        private DigestReader $digests,
        private DeliveryReader $deliveries,
        private AccountReader $accounts,
        private ChurchCalendar $calendar,
    ) {
    }

    /** @return list<DigestLogEntry> */
    public function handle(ListDigestsQuery $q): array
    {
        $this->access->requireSettings();
        $rows = $this->digests->forDate($q->date ?? $this->calendar->today());
        $summaries = $this->deliveries->summaries(array_map(static fn (DigestRow $r): string => $r->id, $rows));

        return array_map(function (DigestRow $r) use ($summaries): DigestLogEntry {
            $summary = $summaries[$r->id] ?? null;

            return new DigestLogEntry(
                $r->id,
                $r->accountId,
                $this->accounts->find($r->accountId)->displayName ?? 'Unknown account',
                $r->outcome,
                $r->eventCount,
                $r->sendAttempts,
                $r->errorCode,
                $summary?->status,
                $summary?->attempts,
                '' === ($summary->errorCode ?? '') ? null : $summary?->errorCode,
                $r->updatedAt,
            );
        }, $rows);
    }
}
