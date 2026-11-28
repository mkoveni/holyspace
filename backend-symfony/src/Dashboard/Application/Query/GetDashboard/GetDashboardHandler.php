<?php

declare(strict_types=1);

namespace App\Dashboard\Application\Query\GetDashboard;

use App\Dashboard\Application\Contract\MetricSource;
use App\Dashboard\Application\Window;
use App\Dashboard\Domain\DashboardException;
use App\Dashboard\Domain\Metric;
use App\IdentityAccess\Application\Contract\PermissionChecker;
use App\LifeEvents\Application\Contract\DashboardEvents;
use App\LifeEvents\Application\Contract\SettingsReader;
use App\Shared\Application\ChurchCalendar;
use DateTimeImmutable;
use DateTimeZone;
use Psr\Clock\ClockInterface;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Builds the home dashboard from what the caller may see. One failing source never hides the others: its
 * statistics come back unavailable, never as zero, and the cause is logged for operators.
 */
final readonly class GetDashboardHandler
{
    /** @param iterable<MetricSource> $sources */
    public function __construct(
        private iterable $sources,
        private PermissionChecker $permissions,
        private DashboardEvents $lifeEvents,
        private SettingsReader $settings,
        private ChurchCalendar $calendar,
        private ClockInterface $clock,
        private LoggerInterface $logger,
    ) {
    }

    public function handle(GetDashboardQuery $q): DashboardView
    {
        $now = $this->clock->now();
        $window = $this->window($q->period);
        $metrics = [];
        foreach ($this->sources as $source) {
            if (!$this->permissions->hasPermission($source->permission())) {
                continue;
            }
            try {
                array_push($metrics, ...$source->metrics($window, $now));
            } catch (Throwable $e) {
                $this->logger->error('Dashboard source failed.', ['source' => $source->name(), 'exception' => $e]);
                $metrics[] = Metric::unavailable($source->name(), ucfirst($source->name()), 'These statistics could not be loaded.', $window->label(), 'Temporarily unavailable. Try again shortly.', $now);
            }
        }

        $events = null;
        $failed = false;
        if ($this->permissions->hasPermission('life_events.read') || $this->permissions->hasPermission('life_events.manage')) {
            try {
                $events = $this->lifeEvents->summary();
            } catch (Throwable $e) {
                $this->logger->error('Dashboard life events failed.', ['exception' => $e]);
                $failed = true;
            }
        }

        return new DashboardView($window->key, $window->from, $window->to, $this->calendar->timeZone(), $metrics, $events, $failed);
    }

    private function window(string $period): Window
    {
        $today = $this->calendar->today();
        $from = match ($period) {
            'week' => $today->plusDays(-((((int) (new DateTimeImmutable($today->iso()))->format('N')) - $this->settings->weekStart() + 7) % 7)),
            'month' => $today->plusDays(-($today->dayOfMonth() - 1)),
            'year' => $today->plusDays(-((int) (new DateTimeImmutable($today->iso()))->format('z'))),
            default => throw DashboardException::invalid('Period must be week, month or year.'),
        };
        $zone = new DateTimeZone($this->calendar->timeZone());

        return new Window(
            $period,
            $from,
            $today,
            new DateTimeImmutable($from->iso().' 00:00:00', $zone),
            new DateTimeImmutable($today->plusDays(1)->iso().' 00:00:00', $zone),
        );
    }
}
