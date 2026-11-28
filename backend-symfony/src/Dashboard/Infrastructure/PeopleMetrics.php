<?php

declare(strict_types=1);

namespace App\Dashboard\Infrastructure;

use App\Dashboard\Application\Contract\MetricSource;
use App\Dashboard\Application\Window;
use App\Dashboard\Domain\Metric;
use App\People\Application\Contract\PeopleStatistics;
use DateTimeImmutable;

final readonly class PeopleMetrics implements MetricSource
{
    public function __construct(private PeopleStatistics $people)
    {
    }

    public function name(): string
    {
        return 'people';
    }

    public function permission(): string
    {
        return 'people.read';
    }

    public function metrics(Window $window, DateTimeImmutable $now): array
    {
        return [
            Metric::ok('people.active_members', 'Active members', 'People whose membership type is Active member, excluding archived people and people who have died.', 'Today', $this->people->activeMembers(), $now),
            Metric::ok('people.new', 'New people', 'People added to the church records in the period, excluding archived people and people who have died.', $window->label(), $this->people->registeredBetween($window->start, $window->end), $now),
        ];
    }
}
