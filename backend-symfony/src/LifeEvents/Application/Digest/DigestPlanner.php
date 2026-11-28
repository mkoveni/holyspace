<?php

declare(strict_types=1);

namespace App\LifeEvents\Application\Digest;

use App\Communications\Application\Contract\DeliveryReader;
use App\IdentityAccess\Application\Contract\ResponsibleAccountDirectory;
use App\LifeEvents\Application\Contract\DigestReader;
use App\LifeEvents\Application\Contract\SettingsReader;
use App\LifeEvents\Domain\DailyDigest;
use App\LifeEvents\Domain\DigestOutcome;
use App\Shared\Application\ChurchCalendar;
use App\Shared\Domain\CalendarDate;
use DateTimeImmutable;
use DateTimeZone;

/**
 * Decides, from the settings and the day's log, what a run has left to do. Read-only and safe to call every minute:
 * nothing happens before the send time, and nothing is planned twice for a recipient who already has an outcome.
 */
final readonly class DigestPlanner
{
    public const string PERMISSION = 'life_events.digest.receive';

    public function __construct(
        private SettingsReader $settings,
        private ChurchCalendar $calendar,
        private ResponsibleAccountDirectory $accounts,
        private DigestReader $digests,
        private DeliveryReader $deliveries,
    ) {
    }

    public function plan(DateTimeImmutable $now): ?DigestPlan
    {
        $schedule = $this->settings->digest();
        if (!$schedule->enabled) {
            return null;
        }
        $local = $now->setTimezone(new DateTimeZone($schedule->timeZone ?? $this->calendar->timeZone()));
        if ($local->format('H:i') < $schedule->sendTime) {
            return null;
        }
        $date = CalendarDate::parse($local->format('Y-m-d'));
        $rows = [];
        foreach ($this->digests->forDate($date) as $row) {
            $rows[$row->accountId] = $row;
        }
        $recipients = [];
        foreach ($this->accounts->search(self::PERMISSION, '') as $account) {
            $row = $rows[$account->id] ?? null;
            if (null === $row || (DigestOutcome::QueueFailed === $row->outcome && $row->sendAttempts < DailyDigest::MAX_ATTEMPTS)) {
                $recipients[] = $account->id;
            }
        }

        return new DigestPlan($date, $recipients, $this->failedDeliveries(array_values($rows)));
    }

    /**
     * @param list<\App\LifeEvents\Application\Contract\DigestRow> $rows
     *
     * @return list<string>
     */
    private function failedDeliveries(array $rows): array
    {
        $queued = array_values(array_filter($rows, static fn ($r): bool => DigestOutcome::Queued === $r->outcome && $r->sendAttempts < DailyDigest::MAX_ATTEMPTS - 1));
        if ([] === $queued) {
            return [];
        }
        $summaries = $this->deliveries->summaries(array_map(static fn ($r): string => $r->id, $queued));

        return array_values(array_map(
            static fn ($r): string => $r->id,
            array_filter($queued, static fn ($r): bool => 'FAILED' === ($summaries[$r->id]->status ?? '')),
        ));
    }
}
