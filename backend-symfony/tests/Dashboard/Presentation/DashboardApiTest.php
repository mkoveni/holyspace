<?php

declare(strict_types=1);

namespace App\Tests\Dashboard\Presentation;

use App\Tests\Support\IdentityApiTestCase;
use Symfony\Component\Uid\Uuid;

final class DashboardApiTest extends IdentityApiTestCase
{
    private string $manager;

    protected function setUp(): void
    {
        parent::setUp();
        $this->accountWith('keeper', ['people.manage', 'people.read', 'life_events.manage', 'life_events.read', 'events.attendance.read']);
        $this->manager = $this->login('keeper');
    }

    public function testItNeedsASignedInAccount(): void
    {
        $this->call('GET', '/api/dashboard');
        self::assertSame(401, $this->code());
    }

    public function testAnAccountWithNoGrantsGetsAnEmptyDashboardNotAnError(): void
    {
        $this->accountWith('plain', ['member.portal']);
        $this->call('GET', '/api/dashboard', $this->login('plain'));

        self::assertSame(200, $this->code());
        self::assertSame([], $this->json()['metrics']);
        self::assertNull($this->json()['lifeEvents']);
    }

    public function testPeopleStatisticsAreLabelledAndCountedByTheirDefinition(): void
    {
        $this->person('Ana', 'ACTIVE_MEMBER');
        $this->person('Ben', 'VISITOR');
        $this->call('GET', '/api/dashboard?period=week', $this->manager);

        self::assertSame(200, $this->code());
        $metrics = array_column($this->json()['metrics'], null, 'key');
        self::assertSame(1, $metrics['people.active_members']['value']);
        self::assertSame(2, $metrics['people.new']['value']);
        self::assertSame('OK', $metrics['people.new']['status']);
        self::assertNotSame('', $metrics['people.new']['definition']);
        // Dates read like "1 Nov to 28 Nov 2026"; a one-day window (the first day of a week or month) is one date.
        self::assertMatchesRegularExpression('/\A\d{1,2} [A-Z][a-z]{2}( \d{4})?( to \d{1,2} [A-Z][a-z]{2} \d{4})?\z/', $metrics['people.new']['period']);
    }

    public function testAttendanceIsUnavailableNotZeroWhenNoEventWasHeld(): void
    {
        $this->call('GET', '/api/dashboard', $this->manager);
        $attendance = array_column($this->json()['metrics'], null, 'key')['attendance.events'];

        self::assertSame('UNAVAILABLE', $attendance['status']);
        self::assertNull($attendance['value']);
        self::assertNotNull($attendance['note']);
    }

    public function testTodaysBirthdaysAndTheWeekAheadCountComeFromLifeEvents(): void
    {
        $person = $this->person('Ana', 'ACTIVE_MEMBER');
        $this->call('GET', '/api/life-events/upcoming?scope=today', $this->manager);
        $today = $this->json()['today'];
        $this->call('POST', '/api/life-events', $this->manager, [
            'requestId' => Uuid::v4()->toRfc4122(), 'typeCode' => 'BIRTHDAY', 'date' => '--'.substr($today, 5), 'personIds' => [$person],
        ]);
        self::assertSame(201, $this->code());

        $this->call('GET', '/api/dashboard', $this->manager);
        $events = $this->json()['lifeEvents'];

        self::assertCount(1, $events['today']);
        self::assertSame('Ana Mabasa', $events['today'][0]['people'][0]['name']);
        self::assertSame(0, $events['upcomingCount']);
        self::assertSame(7, $events['upcomingDays']);
        self::assertFalse($this->json()['lifeEventsUnavailable']);
    }

    public function testAnUnknownPeriodIsRefused(): void
    {
        $this->call('GET', '/api/dashboard?period=decade', $this->manager);
        self::assertSame(400, $this->code());
    }

    private function person(string $name, string $membership): string
    {
        $this->call('POST', '/api/people', $this->manager, ['person' => ['firstName' => $name, 'lastName' => 'Mabasa'], 'membershipType' => $membership]);
        self::assertSame(201, $this->code());

        return (string) $this->json()['id'];
    }
}
