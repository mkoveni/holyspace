<?php

declare(strict_types=1);

namespace App\LifeEvents\Domain;

use App\Shared\Domain\Revision;

/** A kind of life event. Behaviour is data (recurrence, participant counts), so a new type needs no code. */
final readonly class LifeEventType
{
    /** The one type the rest of the system depends on: People keeps its date of birth in step with it. */
    public const string BIRTHDAY = 'BIRTHDAY';

    public function __construct(
        public string $code,
        public string $label,
        public bool $recursAnnually,
        public int $minParticipants,
        public int $maxParticipants,
        public bool $onePerPerson,
        public bool $shownInCalendar,
        public bool $isSystem,
        public bool $active,
        public int $sortOrder,
        public Revision $revision,
    ) {
    }

    /** @param list<string> $personIds */
    public function checkParticipants(array $personIds): void
    {
        $count = count($personIds);
        if (count(array_unique($personIds)) !== $count) {
            throw LifeEventException::invalid('A person can only take part once.');
        }
        if ($count < $this->minParticipants || $count > $this->maxParticipants) {
            throw LifeEventException::invalid(sprintf('%s needs %s.', $this->label, $this->minParticipants === $this->maxParticipants
                ? sprintf('%d person%s', $this->minParticipants, 1 === $this->minParticipants ? '' : 's')
                : sprintf('%d to %d people', $this->minParticipants, $this->maxParticipants)));
        }
    }
}
