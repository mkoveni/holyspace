<?php

declare(strict_types=1);

namespace App\Tests\Dashboard\Support;

use App\Dashboard\Application\Contract\MetricSource;
use App\Dashboard\Application\Window;
use App\Dashboard\Domain\Metric;
use DateTimeImmutable;

final readonly class FixedSource implements MetricSource
{
    public function __construct(private string $name, private string $permission)
    {
    }

    public function name(): string
    {
        return $this->name;
    }

    public function permission(): string
    {
        return $this->permission;
    }

    public function metrics(Window $window, DateTimeImmutable $now): array
    {
        return [Metric::ok($this->name.'.fixed', 'Fixed', 'A fixed number.', $window->label(), 3, $now)];
    }
}
