<?php

declare(strict_types=1);

namespace App\Tests\LifeEvents\Application;

use App\Communications\Application\Contract\DeliveryReader;
use App\Communications\Application\Contract\DeliverySummary;
use App\IdentityAccess\Application\Contract\ResponsibleAccount;
use App\IdentityAccess\Application\Contract\ResponsibleAccountDirectory;
use App\LifeEvents\Application\Contract\DigestReader;
use App\LifeEvents\Application\Contract\DigestRow;
use App\LifeEvents\Application\Contract\SettingsReader;
use App\LifeEvents\Application\Digest\DigestPlanner;
use App\LifeEvents\Domain\DigestOutcome;
use App\LifeEvents\Domain\DigestSchedule;
use App\Shared\Application\ChurchCalendar;
use App\Shared\Domain\CalendarDate;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;

final class DigestPlannerTest extends TestCase
{
    private const string A = '00000000-0000-4000-8000-00000000000a';
    private const string B = '00000000-0000-4000-8000-00000000000b';

    /** @return iterable<string, array{string, ?string, bool}> now (UTC), the digest zone, whether the digest is due */
    public static function clocks(): iterable
    {
        // 03:59 UTC is 05:59 in Johannesburg (UTC+2): one minute early. 04:00 UTC is 06:00 there.
        yield 'a minute before the church time' => ['2026-11-16 03:59:00', null, false];
        yield 'exactly the church time' => ['2026-11-16 04:00:00', null, true];
        yield 'well after the church time' => ['2026-11-16 15:30:00', null, true];
        // The same instant is 04:00 in London (UTC+0) in November, which is before 06:00 there.
        yield 'a different digest zone is judged on its own clock' => ['2026-11-16 04:00:00', 'Europe/London', false];
        yield 'and due once that zone reaches the time' => ['2026-11-16 06:00:00', 'Europe/London', true];
    }

    #[DataProvider('clocks')]
    public function testNothingIsPlannedBeforeTheSendTimeOnTheConfiguredClock(string $now, ?string $zone, bool $due): void
    {
        $planner = $this->planner(DigestSchedule::of(true, '06:00', $zone, false), []);

        $plan = $planner->plan(new DateTimeImmutable($now.' UTC'));

        self::assertSame($due, null !== $plan);
    }

    public function testAnOffDigestPlansNothing(): void
    {
        self::assertNull($this->planner(DigestSchedule::of(false, '00:00', null, false), [])->plan(new DateTimeImmutable('2026-11-16 12:00:00 UTC')));
    }

    public function testTheDayIsTheLocalDayNotTheUtcDay(): void
    {
        // 22:30 UTC on the 14th is already 00:30 on the 15th in Johannesburg.
        $plan = $this->planner(DigestSchedule::of(true, '00:00', null, false), [])->plan(new DateTimeImmutable('2026-11-14 22:30:00 UTC'));

        self::assertSame('2026-11-15', $plan?->date->iso());
    }

    public function testOnlyRecipientsWithoutAnOutcomeOrWithRetriesLeftArePlanned(): void
    {
        $rows = [
            $this->row(self::A, DigestOutcome::SkippedEmpty, 0),
            $this->row(self::B, DigestOutcome::QueueFailed, 1),
        ];
        $planner = $this->planner(DigestSchedule::of(true, '00:00', null, false), $rows, [self::A, self::B, '00000000-0000-4000-8000-00000000000c']);

        $plan = $planner->plan(new DateTimeImmutable('2026-11-16 12:00:00 UTC'));

        self::assertSame([self::B, '00000000-0000-4000-8000-00000000000c'], $plan?->recipientIds);
    }

    public function testAFailureThatUsedItsThreeTriesIsLeftAlone(): void
    {
        $rows = [$this->row(self::A, DigestOutcome::QueueFailed, 3)];

        $plan = $this->planner(DigestSchedule::of(true, '00:00', null, false), $rows, [self::A])->plan(new DateTimeImmutable('2026-11-16 12:00:00 UTC'));

        self::assertTrue($plan?->isEmpty());
    }

    public function testOnlyDefinitelyFailedDeliveriesWithRetriesLeftAreRetried(): void
    {
        $rows = [
            $this->row(self::A, DigestOutcome::Queued, 0),
            $this->row(self::B, DigestOutcome::Queued, 2),
        ];
        $statuses = [self::A => 'FAILED', self::B => 'FAILED'];

        $plan = $this->planner(DigestSchedule::of(true, '00:00', null, false), $rows, [self::A, self::B], $statuses)->plan(new DateTimeImmutable('2026-11-16 12:00:00 UTC'));

        self::assertSame([self::A], $plan?->retryDigestIds);
        $unknown = $this->planner(DigestSchedule::of(true, '00:00', null, false), $rows, [self::A, self::B], [self::A => 'UNKNOWN', self::B => 'UNKNOWN'])->plan(new DateTimeImmutable('2026-11-16 12:00:00 UTC'));
        self::assertSame([], $unknown?->retryDigestIds);
    }

    private function row(string $account, DigestOutcome $outcome, int $attempts): DigestRow
    {
        return new DigestRow($account, CalendarDate::parse('2026-11-16'), $account, $outcome, 0, DigestOutcome::Queued === $outcome ? $account : null, $attempts, '', new DateTimeImmutable('2026-11-16 00:00:00 UTC'));
    }

    /**
     * @param list<DigestRow>       $rows
     * @param list<string>          $recipients account ids holding the permission
     * @param array<string, string> $statuses   delivery status by digest id
     */
    private function planner(DigestSchedule $schedule, array $rows, array $recipients = [self::A], array $statuses = []): DigestPlanner
    {
        $settings = $this->createStub(SettingsReader::class);
        $settings->method('digest')->willReturn($schedule);
        $accounts = $this->createStub(ResponsibleAccountDirectory::class);
        $accounts->method('search')->willReturn(array_map(static fn (string $id): ResponsibleAccount => new ResponsibleAccount($id, 'Name'), $recipients));
        $digests = $this->createStub(DigestReader::class);
        $digests->method('forDate')->willReturn($rows);
        $deliveries = $this->createStub(DeliveryReader::class);
        $summaries = [];
        foreach ($statuses as $id => $status) {
            $summaries[$id] = new DeliverySummary($id, $id, $status, new DateTimeImmutable('2026-11-16 00:00:00 UTC'), 1, '', false, 1);
        }
        $deliveries->method('summaries')->willReturn($summaries);

        return new DigestPlanner($settings, new ChurchCalendar(new MockClock('2026-11-16 00:00:00 UTC'), 'Africa/Johannesburg'), $accounts, $digests, $deliveries);
    }
}
