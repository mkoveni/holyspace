<?php

declare(strict_types=1);

namespace App\Tests\Dashboard\Support;

use App\Dashboard\Application\Contract\MetricSource;
use App\Dashboard\Application\Window;
use DateTimeImmutable;
use RuntimeException;

final class FailingSource implements MetricSource
{
    public int $calls = 0;

    public function __construct(private readonly string $name, private readonly string $permission)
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
        ++$this->calls;

        throw new RuntimeException('The data source is down.');
    }
}
