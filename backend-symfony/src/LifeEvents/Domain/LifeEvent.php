<?php

declare(strict_types=1);

namespace App\LifeEvents\Domain;

use App\Shared\Domain\Revision;
use DateTimeImmutable;

/** One life event of one or two people. Archiving hides it from every view without touching the people involved. */
final readonly class LifeEvent
{
    public const int NOTES_MAX = 2000;
    public const int DESCRIPTION_MAX = 300;

    /** @param array<string, ParticipantRole> $participants person id => role */
    private function __construct(
        public string $id,
        public string $typeCode,
        public EventDate $date,
        public array $participants,
        public string $description,
        public string $notes,
        public Visibility $visibility,
        public LifeEventStatus $status,
        public ?string $createdBy,
        public Revision $revision,
    ) {
    }

    /** @param list<string> $personIds the first is the subject; a second is the spouse */
    public static function record(
        string $id,
        LifeEventType $type,
        EventDate $date,
        array $personIds,
        string $description,
        string $notes,
        Visibility $visibility,
        ?string $actorId,
        DateTimeImmutable $now,
    ): self {
        if (!$type->active) {
            throw LifeEventException::invalid('This event type is no longer in use.');
        }
        $type->checkParticipants($personIds);

        return new self($id, $type->code, $date, self::roles($personIds), self::text($description, 'Description', self::DESCRIPTION_MAX), self::text($notes, 'Notes', self::NOTES_MAX), $visibility, LifeEventStatus::Active, $actorId, Revision::start($now));
    }

    /**
     * @param array<string, ParticipantRole> $participants
     */
    public static function reconstitute(string $id, string $typeCode, EventDate $date, array $participants, string $description, string $notes, Visibility $visibility, LifeEventStatus $status, ?string $createdBy, Revision $revision): self
    {
        return new self($id, $typeCode, $date, $participants, $description, $notes, $visibility, $status, $createdBy, $revision);
    }

    /** @param list<string> $personIds */
    public function correct(LifeEventType $type, EventDate $date, array $personIds, string $description, string $notes, Visibility $visibility, int $expectedVersion, DateTimeImmutable $now): self
    {
        if (LifeEventStatus::Active !== $this->status) {
            throw LifeEventException::conflict('Restore the event before editing it.');
        }
        $type->checkParticipants($personIds);

        return new self($this->id, $this->typeCode, $date, self::roles($personIds), self::text($description, 'Description', self::DESCRIPTION_MAX), self::text($notes, 'Notes', self::NOTES_MAX), $visibility, $this->status, $this->createdBy, $this->revision->next($expectedVersion, $now));
    }

    public function archive(int $expectedVersion, DateTimeImmutable $now): self
    {
        if (LifeEventStatus::Archived === $this->status) {
            throw LifeEventException::conflict('This event is already archived.');
        }

        return $this->withStatus(LifeEventStatus::Archived, $expectedVersion, $now);
    }

    public function restore(int $expectedVersion, DateTimeImmutable $now): self
    {
        if (LifeEventStatus::Active === $this->status) {
            throw LifeEventException::conflict('This event is not archived.');
        }

        return $this->withStatus(LifeEventStatus::Active, $expectedVersion, $now);
    }

    /** @return list<string> */
    public function personIds(): array
    {
        return array_keys($this->participants);
    }

    private function withStatus(LifeEventStatus $status, int $expectedVersion, DateTimeImmutable $now): self
    {
        return new self($this->id, $this->typeCode, $this->date, $this->participants, $this->description, $this->notes, $this->visibility, $status, $this->createdBy, $this->revision->next($expectedVersion, $now));
    }

    /**
     * @param list<string> $personIds
     *
     * @return array<string, ParticipantRole>
     */
    private static function roles(array $personIds): array
    {
        $roles = [];
        foreach ($personIds as $i => $personId) {
            $roles[strtolower($personId)] = 0 === $i ? ParticipantRole::Subject : ParticipantRole::Spouse;
        }

        return $roles;
    }

    private static function text(string $value, string $label, int $max): string
    {
        $value = trim($value);
        if (mb_strlen($value) > $max) {
            throw LifeEventException::invalid(sprintf('%s can have at most %d characters.', $label, $max));
        }

        return $value;
    }
}
