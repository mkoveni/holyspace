<?php

declare(strict_types=1);

namespace App\Dashboard\Application\Contract;

use App\Dashboard\Application\Window;
use App\Dashboard\Domain\Metric;
use DateTimeImmutable;

/** One group of statistics from one data source. The dashboard shows it only to callers holding its permission. */
interface MetricSource
{
    /** Stable name used when the source fails and its statistics cannot be shown. */
    public function name(): string;

    public function permission(): string;

    /** @return list<Metric> */
    public function metrics(Window $window, DateTimeImmutable $now): array;
}
