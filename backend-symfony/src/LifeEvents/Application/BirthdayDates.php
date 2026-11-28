<?php

declare(strict_types=1);

namespace App\LifeEvents\Application;

use App\LifeEvents\Domain\LifeEvent;
use App\LifeEvents\Domain\LifeEventType;
use App\People\Application\Contract\BirthDateRegistry;
use App\Shared\Domain\CalendarDate;
use DateTimeImmutable;

/**
 * Life events own birthdays; People keeps a copy of a known full birth date for age categories and safeguarding.
 * A birthday without a year clears that copy, because People cannot store a date it does not fully know.
 */
final readonly class BirthdayDates
{
    public function __construct(private BirthDateRegistry $registry)
    {
    }

    public function publish(string $actorId, LifeEvent $event, DateTimeImmutable $now): void
    {
        if (LifeEventType::BIRTHDAY !== $event->typeCode) {
            return;
        }
        $date = null === $event->date->year ? null : CalendarDate::of($event->date->year, $event->date->month, $event->date->day);
        $this->registry->set($actorId, $event->personIds()[0], $date, $now);
    }
}
