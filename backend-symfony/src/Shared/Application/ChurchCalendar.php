<?php

declare(strict_types=1);

namespace App\Shared\Application;

use App\Shared\Domain\CalendarDate;
use DateTimeZone;
use Exception;
use Psr\Clock\ClockInterface;

/**
 * "Today" as the church sees it: ages and future-date checks use the church's time zone, not UTC. The zone the church
 * chose wins; the deployment default applies until then, or if the stored value can no longer be read.
 */
final readonly class ChurchCalendar
{
    private DateTimeZone $default;

    public function __construct(private ClockInterface $clock, private string $timeZone, private ?ChurchTimeZones $chosen = null)
    {
        $this->default = new DateTimeZone($timeZone);
    }

    public function today(): CalendarDate
    {
        return CalendarDate::fromInstant($this->clock->now(), $this->zone());
    }

    public function timeZone(): string
    {
        return $this->zone()->getName();
    }

    private function zone(): DateTimeZone
    {
        $chosen = $this->chosen?->chosen();
        if (null === $chosen) {
            return $this->default;
        }
        try {
            return new DateTimeZone($chosen);
        } catch (Exception) {
            return $this->default;
        }
    }
}
