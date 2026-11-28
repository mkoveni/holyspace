<?php

declare(strict_types=1);

namespace App\People\Infrastructure;

use App\People\Application\Contract\BirthDateRegistry;
use App\People\Application\Contract\PeopleAuditWriter;
use App\People\Domain\PeopleException;
use App\People\Domain\Repository\PersonRepository;
use App\Shared\Application\ChurchCalendar;
use App\Shared\Domain\CalendarDate;
use DateTimeImmutable;

final readonly class PublishedBirthDateRegistry implements BirthDateRegistry
{
    public function __construct(private PersonRepository $people, private PeopleAuditWriter $audit, private ChurchCalendar $calendar)
    {
    }

    public function set(string $actorId, string $personId, ?CalendarDate $date, DateTimeImmutable $now): void
    {
        $person = $this->people->findForUpdate($personId) ?? throw PeopleException::missing('Person');
        $current = $person->details->dateOfBirth;
        if (null === $current ? null === $date : (null !== $date && $current->equals($date))) {
            return;
        }
        $this->people->update($person->withDateOfBirth($date, $this->calendar->today(), $now));
        $this->audit->audit($actorId, 'person.birth_date_set', $person->id, $now);
    }
}
