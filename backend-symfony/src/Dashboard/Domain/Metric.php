<?php

declare(strict_types=1);

namespace App\Dashboard\Domain;

use DateTimeImmutable;

/**
 * One statistic with its label, definition and period. A value is carried only when the number can be trusted
 * or is flagged as probably incomplete; an unavailable metric never shows a zero in its place.
 */
final readonly class Metric
{
    private function __construct(
        public string $key,
        public string $label,
        public string $definition,
        public string $period,
        public ?int $value,
        public MetricStatus $status,
        public ?string $note,
        public DateTimeImmutable $asOf,
    ) {
    }

    public static function ok(string $key, string $label, string $definition, string $period, int $value, DateTimeImmutable $asOf): self
    {
        return new self($key, $label, $definition, $period, $value, MetricStatus::Ok, null, $asOf);
    }

    public static function stale(string $key, string $label, string $definition, string $period, int $value, string $note, DateTimeImmutable $asOf): self
    {
        return new self($key, $label, $definition, $period, $value, MetricStatus::Stale, $note, $asOf);
    }

    public static function unavailable(string $key, string $label, string $definition, string $period, string $note, DateTimeImmutable $asOf): self
    {
        return new self($key, $label, $definition, $period, null, MetricStatus::Unavailable, $note, $asOf);
    }
}
