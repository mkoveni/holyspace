<?php

declare(strict_types=1);

namespace App\Dashboard\Infrastructure;

use App\ChildrenMinistry\Reporting\Application\Contract\AttendanceCounts;
use App\Dashboard\Application\Contract\MetricSource;
use App\Dashboard\Application\Window;
use App\Dashboard\Domain\Metric;
use DateTimeImmutable;

/** Children's ministry attendance: how many different children were checked in during the period. */
final readonly class ChildrenMetrics implements MetricSource
{
    private const string DEFINITION = 'Different children checked in to children\'s ministry sessions in the period. A child who came more than once counts once.';

    public function __construct(private AttendanceCounts $counts)
    {
    }

    public function name(): string
    {
        return 'children';
    }

    public function permission(): string
    {
        return 'children.read';
    }

    public function metrics(Window $window, DateTimeImmutable $now): array
    {
        $count = $this->counts->between($window->start, $window->end);
        if (0 === $count->visits) {
            return [Metric::unavailable('children.attending', 'Children attending', self::DEFINITION, $window->label(), 'No children were checked in during this period.', $now)];
        }

        return [Metric::ok('children.attending', 'Children attending', self::DEFINITION, $window->label(), $count->children, $now)];
    }
}
