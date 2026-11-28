<?php

declare(strict_types=1);

namespace App\Tests\LifeEvents\Domain;

use App\LifeEvents\Domain\EventDate;
use App\LifeEvents\Domain\LifeEvent;
use App\LifeEvents\Domain\LifeEventException;
use App\LifeEvents\Domain\LifeEventType;
use App\LifeEvents\Domain\Visibility;
use App\Shared\Domain\Revision;
use App\Shared\Domain\StaleRevisionException;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

final class LifeEventTest extends TestCase
{
    private const string A = '00000000-0000-4000-8000-00000000000a';
    private const string B = '00000000-0000-4000-8000-00000000000b';
    private const string ID = '00000000-0000-4000-8000-0000000000e1';

    private DateTimeImmutable $now;

    protected function setUp(): void
    {
        $this->now = new DateTimeImmutable('2026-11-14T08:00:00Z');
    }

    public function testAMarriageNeedsOneOrTwoPeopleAndAnArchivedEventIsReadOnly(): void
    {
        $event = LifeEvent::record(self::ID, $this->type('MARRIAGE', 1, 2), EventDate::parse('--06-05'), [self::A, self::B], '', '', Visibility::Staff, null, $this->now);

        self::assertSame([self::A, self::B], $event->personIds());
        $archived = $event->archive(0, $this->now);
        $this->expectException(LifeEventException::class);
        $archived->correct($this->type('MARRIAGE', 1, 2), EventDate::parse('--06-06'), [self::A], '', '', Visibility::Staff, 1, $this->now);
    }

    public function testTooManyPeopleAreRefused(): void
    {
        $this->expectException(LifeEventException::class);
        LifeEvent::record(self::ID, $this->type('BIRTHDAY', 1, 1), EventDate::parse('--01-01'), [self::A, self::B], '', '', Visibility::Staff, null, $this->now);
    }

    public function testTheSamePersonCannotTakePartTwice(): void
    {
        $this->expectException(LifeEventException::class);
        LifeEvent::record(self::ID, $this->type('MARRIAGE', 1, 2), EventDate::parse('--01-01'), [self::A, self::A], '', '', Visibility::Staff, null, $this->now);
    }

    public function testAStaleVersionIsRefused(): void
    {
        $event = LifeEvent::record(self::ID, $this->type('BIRTHDAY', 1, 1), EventDate::parse('--01-01'), [self::A], '', '', Visibility::Staff, null, $this->now);

        $this->expectException(StaleRevisionException::class);
        $event->archive(5, $this->now);
    }

    public function testAnInactiveTypeCannotBeRecorded(): void
    {
        $this->expectException(LifeEventException::class);
        LifeEvent::record(self::ID, $this->type('BIRTHDAY', 1, 1, active: false), EventDate::parse('--01-01'), [self::A], '', '', Visibility::Staff, null, $this->now);
    }

    public function testNotesAreLimited(): void
    {
        $this->expectException(LifeEventException::class);
        LifeEvent::record(self::ID, $this->type('BIRTHDAY', 1, 1), EventDate::parse('--01-01'), [self::A], '', str_repeat('x', 2001), Visibility::Staff, null, $this->now);
    }

    private function type(string $code, int $min, int $max, bool $active = true): LifeEventType
    {
        return new LifeEventType($code, ucfirst(strtolower($code)), true, $min, $max, false, true, true, $active, 10, Revision::start($this->now));
    }
}
