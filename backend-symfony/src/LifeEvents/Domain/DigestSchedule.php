<?php

declare(strict_types=1);

namespace App\LifeEvents\Domain;

use DateTimeZone;

/** When the daily email goes out and whether a day without events still gets one. A null zone means the church's. */
final readonly class DigestSchedule
{
    private function __construct(public bool $enabled, public string $sendTime, public ?string $timeZone, public bool $sendEmpty)
    {
    }

    /** @param string $sendTime HH:MM on a 24-hour clock */
    public static function of(bool $enabled, string $sendTime, ?string $timeZone, bool $sendEmpty): self
    {
        if (1 !== preg_match('/\A([01]\d|2[0-3]):([0-5]\d)\z/', $sendTime)) {
            throw LifeEventException::invalid('The send time must be a 24-hour time such as 06:00.');
        }
        $zone = null === $timeZone ? null : trim($timeZone);
        if ('' === $zone) {
            $zone = null;
        }
        if (null !== $zone && !\in_array($zone, DateTimeZone::listIdentifiers(), true)) {
            throw LifeEventException::invalid('Choose a time zone from the list, such as Africa/Johannesburg.');
        }

        return new self($enabled, $sendTime, $zone, $sendEmpty);
    }

    public static function off(): self
    {
        return new self(false, '06:00', null, false);
    }
}
