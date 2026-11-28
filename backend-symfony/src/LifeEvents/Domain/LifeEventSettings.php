<?php

declare(strict_types=1);

namespace App\LifeEvents\Domain;

use App\Shared\Domain\Revision;
use DateTimeImmutable;

/** How the church counts its week. The time zone is the church-wide setting every context shares. */
final readonly class LifeEventSettings
{
    private function __construct(public int $weekStart, public DigestSchedule $digest, public ?string $updatedBy, public Revision $revision)
    {
    }

    public static function reconstitute(int $weekStart, DigestSchedule $digest, ?string $updatedBy, Revision $revision): self
    {
        return new self($weekStart, $digest, $updatedBy, $revision);
    }

    /** @param int $weekStart ISO weekday: 1 Monday to 7 Sunday */
    public function change(int $weekStart, DigestSchedule $digest, string $actorId, int $expectedVersion, DateTimeImmutable $now): self
    {
        if ($weekStart < 1 || $weekStart > 7) {
            throw LifeEventException::invalid('The week must start on a day from 1 (Monday) to 7 (Sunday).');
        }

        return new self($weekStart, $digest, $actorId, $this->revision->next($expectedVersion, $now));
    }
}
