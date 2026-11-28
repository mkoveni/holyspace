<?php

declare(strict_types=1);

namespace App\Tests\Dashboard\Application;

use App\Dashboard\Application\Contract\MetricSource;
use App\Dashboard\Application\Query\GetDashboard\GetDashboardHandler;
use App\Dashboard\Application\Query\GetDashboard\GetDashboardQuery;
use App\Dashboard\Domain\DashboardException;
use App\Dashboard\Domain\MetricStatus;
use App\LifeEvents\Application\Contract\DashboardEvents;
use App\LifeEvents\Application\Contract\DashboardEventsSummary;
use App\LifeEvents\Application\Contract\SettingsReader;
use App\LifeEvents\Domain\DigestSchedule;
use App\Shared\Application\ChurchCalendar;
use App\Tests\Dashboard\Support\FailingSource;
use App\Tests\Dashboard\Support\FixedSource;
use App\Tests\Support\AllowedPermissions;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Component\Clock\MockClock;

final class GetDashboardHandlerTest extends TestCase
{
    private MockClock $clock;

    protected function setUp(): void
    {
        // 22:30 UTC on Saturday 14 November is already 00:30 on Sunday 15 November in Johannesburg.
        $this->clock = new MockClock('2026-11-14 22:30:00 UTC');
    }

    public function testOneFailingSourceDoesNotHideTheOthersAndIsNeverShownAsZero(): void
    {
        $handler = $this->handler([new FailingSource('attendance', 'events.attendance.read'), new FixedSource('people', 'people.read')], ['events.attendance.read', 'people.read']);

        $metrics = $handler->handle(new GetDashboardQuery('month'))->metrics;

        self::assertSame(['attendance', 'people.fixed'], array_column($metrics, 'key'));
        self::assertSame(MetricStatus::Unavailable, $metrics[0]->status);
        self::assertNull($metrics[0]->value);
        self::assertSame(MetricStatus::Ok, $metrics[1]->status);
    }

    public function testSourcesTheCallerMayNotSeeAreSkippedAndNeverRun(): void
    {
        $failing = new FailingSource('attendance', 'events.attendance.read');
        $handler = $this->handler([$failing, new FixedSource('people', 'people.read')], ['people.read']);

        $view = $handler->handle(new GetDashboardQuery());

        self::assertSame(['people.fixed'], array_column($view->metrics, 'key'));
        self::assertNull($view->lifeEvents);
        self::assertSame(0, $failing->calls);
    }

    public function testPeriodsAreCountedInChurchTimeUsingTheConfiguredWeekStart(): void
    {
        $week = $this->handler([], [])->handle(new GetDashboardQuery('week'));
        $sundayWeek = $this->handler([], [], weekStart: 7)->handle(new GetDashboardQuery('week'));
        $month = $this->handler([], [])->handle(new GetDashboardQuery('month'));
        $year = $this->handler([], [])->handle(new GetDashboardQuery('year'));

        self::assertSame('2026-11-15', $week->to->iso());
        self::assertSame('2026-11-09', $week->from->iso());
        self::assertSame('2026-11-15', $sundayWeek->from->iso());
        self::assertSame('2026-11-01', $month->from->iso());
        self::assertSame('2026-01-01', $year->from->iso());
        self::assertSame('Africa/Johannesburg', $year->timeZone);
    }

    public function testAnUnknownPeriodIsRefused(): void
    {
        $this->expectException(DashboardException::class);
        $this->handler([], [])->handle(new GetDashboardQuery('decade'));
    }

    /**
     * @param list<MetricSource> $sources
     * @param list<string>       $granted
     */
    private function handler(array $sources, array $granted, int $weekStart = 1): GetDashboardHandler
    {
        $settings = new class ($weekStart) implements SettingsReader {
            public function __construct(private readonly int $weekStart)
            {
            }

            public function weekStart(): int
            {
                return $this->weekStart;
            }

            public function digest(): DigestSchedule
            {
                return DigestSchedule::off();
            }

            public function version(): int
            {
                return 0;
            }
        };
        $events = new class () implements DashboardEvents {
            public function summary(): DashboardEventsSummary
            {
                return new DashboardEventsSummary([], 0, 7);
            }
        };

        return new GetDashboardHandler($sources, new AllowedPermissions($granted), $events, $settings, new ChurchCalendar($this->clock, 'Africa/Johannesburg'), $this->clock, new NullLogger());
    }
}
