<?php

declare(strict_types=1);

namespace App\Dashboard\Infrastructure;

use App\Dashboard\Application\Contract\MetricSource;
use App\Dashboard\Application\Window;
use App\Dashboard\Domain\Metric;
use App\Events\Application\Contract\EventReportReader;
use DateTimeImmutable;

/** Attendance at church events. Children's ministry sessions keep their own attendance and are not included. */
final readonly class AttendanceMetrics implements MetricSource
{
    private const string DEFINITION = 'People recorded present at church events held in the period. Children\'s ministry sessions are not included.';

    public function __construct(private EventReportReader $reports)
    {
    }

    public function name(): string
    {
        return 'attendance';
    }

    public function permission(): string
    {
        return 'events.attendance.read';
    }

    public function metrics(Window $window, DateTimeImmutable $now): array
    {
        $totals = $this->reports->totals(null, '', $window->start, $window->end, $now);
        if (0 === $totals->occurrences) {
            return [Metric::unavailable('attendance.events', 'Event attendance', self::DEFINITION, $window->label(), 'No events were held in this period.', $now)];
        }
        if (0 === $totals->attended) {
            return [Metric::stale('attendance.events', 'Event attendance', self::DEFINITION, $window->label(), 0, 'Events were held but no attendance has been recorded yet.', $now)];
        }

        return [Metric::ok('attendance.events', 'Event attendance', self::DEFINITION, $window->label(), $totals->attended, $now)];
    }
}
