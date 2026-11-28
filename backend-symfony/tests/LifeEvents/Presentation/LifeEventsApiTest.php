<?php

declare(strict_types=1);

namespace App\Tests\LifeEvents\Presentation;

use App\Tests\Support\IdentityApiTestCase;
use DateTimeImmutable;
use Symfony\Component\Uid\Uuid;

final class LifeEventsApiTest extends IdentityApiTestCase
{
    private string $admin;
    private string $reader;
    private string $stranger;

    protected function setUp(): void
    {
        parent::setUp();
        $this->accountWith('keeper', ['people.manage', 'people.read', 'life_events.manage', 'life_events.read', 'life_events.notes.read']);
        $this->admin = $this->login('keeper');
        $this->accountWith('viewer', ['life_events.read']);
        $this->reader = $this->login('viewer');
        $this->accountWith('nobody', ['people.read']);
        $this->stranger = $this->login('nobody');
    }

    public function testPermissionsGateEveryEndpoint(): void
    {
        $person = $this->person('Thandi');
        $body = $this->birthday($person, '--03-14');

        $this->call('POST', '/api/life-events', null, $body);
        self::assertSame(401, $this->code());
        $this->call('POST', '/api/life-events', $this->reader, $body);
        self::assertSame(403, $this->code());
        $this->call('GET', '/api/life-events/upcoming?scope=month', $this->stranger);
        self::assertSame(403, $this->code());
        $this->call('GET', '/api/life-events/upcoming?scope=month', $this->reader);
        self::assertSame(200, $this->code());
        self::assertSame(0, $this->rows('life_events', "type_code = 'BIRTHDAY' AND event_day = 14"));
    }

    public function testABirthdayWithoutAYearRecursAndLeavesThePersonsDateAlone(): void
    {
        $person = $this->person('Thandi');
        $id = $this->record($this->birthday($person, '--03-14'));

        $this->call('GET', '/api/life-events/upcoming?scope=month&year=2031&month=3', $this->reader);
        self::assertSame(200, $this->code());
        $items = $this->json()['items'];
        self::assertCount(1, $items);
        self::assertSame($id, $items[0]['eventId']);
        self::assertSame('2031-03-14', $items[0]['on']);
        self::assertNull($items[0]['years']);
        self::assertSame('Thandi Mabasa', $items[0]['people'][0]['name']);
        self::assertNull($this->dateOfBirth($person));
    }

    public function testAFullBirthdayIsCopiedToThePersonAndFollowsEditsMadeThere(): void
    {
        $person = $this->person('Sipho');
        $id = $this->record($this->birthday($person, '1990-07-02'));
        self::assertSame('1990-07-02', $this->dateOfBirth($person));

        $this->call('GET', "/api/people/$person", $this->admin);
        $version = (int) $this->json()['version'];
        $this->call('PUT', "/api/people/$person", $this->admin, [
            'expectedVersion' => $version,
            'person' => ['firstName' => 'Sipho', 'lastName' => 'Mabasa', 'dateOfBirth' => '1991-08-03'],
            'membershipType' => 'VISITOR',
        ]);
        self::assertSame(204, $this->code());

        $this->call('GET', "/api/life-events/$id", $this->admin);
        self::assertSame('1991-08-03', $this->json()['date']);
        self::assertSame(1, $this->rows('life_events', "type_code = 'BIRTHDAY'"));
    }

    public function testRegisteringAPersonWithABirthDateCreatesTheirBirthday(): void
    {
        $this->call('POST', '/api/people', $this->admin, ['person' => ['firstName' => 'Lerato', 'lastName' => 'Dlamini', 'dateOfBirth' => '2015-02-01']]);
        self::assertSame(201, $this->code(), $this->message());

        $this->call('GET', '/api/life-events/upcoming?scope=month&year=2030&month=2', $this->reader);
        self::assertSame('Lerato Dlamini', $this->json()['items'][0]['people'][0]['name']);
        self::assertSame(15, $this->json()['items'][0]['years']);
    }

    public function testArchivingABirthdayHidesItWithoutClearingThePersonsDate(): void
    {
        $person = $this->person('Sipho');
        $id = $this->record($this->birthday($person, '1990-07-02'));

        $this->call('POST', "/api/life-events/$id/archive", $this->admin, ['expectedVersion' => 0]);
        self::assertSame(204, $this->code());

        $this->call('GET', '/api/life-events/upcoming?scope=year&year=2030', $this->reader);
        self::assertSame([], $this->json()['items']);
        self::assertSame('1990-07-02', $this->dateOfBirth($person));

        $this->call('POST', "/api/life-events/$id/restore", $this->admin, ['expectedVersion' => 1]);
        self::assertSame(204, $this->code());
        $this->call('GET', '/api/life-events/upcoming?scope=year&year=2030', $this->reader);
        self::assertCount(1, $this->json()['items']);
    }

    public function testClearingTheDateInPeopleArchivesTheBirthday(): void
    {
        $person = $this->person('Sipho');
        $id = $this->record($this->birthday($person, '1990-07-02'));
        $this->call('GET', "/api/people/$person", $this->admin);
        $this->call('PUT', "/api/people/$person", $this->admin, [
            'expectedVersion' => (int) $this->json()['version'],
            'person' => ['firstName' => 'Sipho', 'lastName' => 'Mabasa'],
            'membershipType' => 'VISITOR',
        ]);
        self::assertSame(204, $this->code());

        $this->call('GET', "/api/life-events/$id", $this->admin);
        self::assertSame('ARCHIVED', $this->json()['status']);
    }

    public function testAPersonHasOneActiveBirthday(): void
    {
        $person = $this->person('Thandi');
        $this->record($this->birthday($person, '--03-14'));

        $this->call('POST', '/api/life-events', $this->admin, $this->birthday($person, '--03-15'));
        self::assertSame(409, $this->code());
    }

    public function testAMarriageNamesBothPeopleAndAppearsForEach(): void
    {
        $a = $this->person('Ana');
        $b = $this->person('Ben');
        $id = $this->record(['typeCode' => 'MARRIAGE', 'date' => '2010-06-05', 'personIds' => [$a, $b]]);

        $this->call('GET', "/api/life-events/people/$b", $this->reader);
        self::assertSame($id, $this->json()['items'][0]['id']);
        $this->call('GET', '/api/life-events/upcoming?scope=month&year=2030&month=6&type=MARRIAGE', $this->reader);
        self::assertCount(2, $this->json()['items'][0]['people']);
        self::assertSame(20, $this->json()['items'][0]['years']);
    }

    public function testBaptismsAreRecordedButNotShownOnTheCalendar(): void
    {
        $person = $this->person('Ana');
        $this->record(['typeCode' => 'BAPTISM', 'date' => '2020-06-05', 'personIds' => [$person]]);

        $this->call('GET', '/api/life-events/upcoming?scope=year&year=2030', $this->reader);
        self::assertSame([], $this->json()['items']);
        $this->call('GET', "/api/life-events/people/$person", $this->reader);
        self::assertCount(1, $this->json()['items']);
    }

    public function testNotesAndRestrictedEventsNeedTheNotesPermission(): void
    {
        $a = $this->person('Ana');
        $b = $this->person('Ben');
        $open = $this->record(['typeCode' => 'MARRIAGE', 'date' => '2010-06-05', 'personIds' => [$a, $b], 'notes' => 'Counselling in 2009']);
        $hidden = $this->record($this->birthday($a, '--01-09') + ['visibility' => 'RESTRICTED']);

        $this->call('GET', "/api/life-events/$open", $this->admin);
        self::assertSame('Counselling in 2009', $this->json()['notes']);
        $this->call('GET', "/api/life-events/$open", $this->reader);
        self::assertNull($this->json()['notes']);
        $this->call('GET', "/api/life-events/$hidden", $this->reader);
        self::assertSame(404, $this->code());
        $this->call('GET', '/api/life-events/upcoming?scope=year&year=2030', $this->reader);
        self::assertSame(['MARRIAGE'], array_column($this->json()['items'], 'typeCode'));
    }

    public function testEditingWithoutTheNotesPermissionKeepsNotesAndCannotChangeThem(): void
    {
        $this->accountWith('clerk', ['life_events.manage', 'life_events.read']);
        $clerk = $this->login('clerk');
        $a = $this->person('Ana');
        $b = $this->person('Ben');
        $id = $this->record(['typeCode' => 'MARRIAGE', 'date' => '2010-06-05', 'personIds' => [$a, $b], 'notes' => 'Counselling in 2009', 'visibility' => 'STAFF']);
        $edit = ['typeCode' => 'MARRIAGE', 'date' => '2010-06-06', 'personIds' => [$a, $b], 'description' => 'Garden wedding', 'expectedVersion' => 0];

        $this->call('PUT', "/api/life-events/$id", $clerk, $edit);
        self::assertSame(204, $this->code());
        self::assertSame('Counselling in 2009', (string) $this->connection->fetchOne('SELECT notes FROM life_events WHERE id = ?', [$id]));
        self::assertSame('2010-06-06', (string) $this->connection->fetchOne('SELECT make_date(event_year, event_month, event_day) FROM life_events WHERE id = ?', [$id]));

        $this->call('PUT', "/api/life-events/$id", $clerk, ['notes' => 'Changed', 'expectedVersion' => 1] + $edit);
        self::assertSame(403, $this->code());
        $this->call('PUT', "/api/life-events/$id", $clerk, ['visibility' => 'RESTRICTED', 'expectedVersion' => 1] + $edit);
        self::assertSame(403, $this->code());
        $this->call('POST', '/api/life-events', $clerk, ['requestId' => Uuid::v4()->toRfc4122(), 'typeCode' => 'BAPTISM', 'date' => '2020-01-01', 'personIds' => [$a], 'notes' => 'x']);
        self::assertSame(403, $this->code());
        self::assertSame('Counselling in 2009', (string) $this->connection->fetchOne('SELECT notes FROM life_events WHERE id = ?', [$id]));
    }

    public function testRecordingIsIdempotentAndMalformedInputIsRefused(): void
    {
        $person = $this->person('Thandi');
        $body = $this->birthday($person, '--03-14');
        $first = $this->record($body);
        $this->call('POST', '/api/life-events', $this->admin, $body);
        self::assertSame(201, $this->code());
        self::assertSame($first, $this->json()['id']);
        self::assertSame(1, $this->rows('life_events'));

        foreach ([['date' => '--02-30'], ['date' => 'soon'], ['typeCode' => 'NOPE'], ['personIds' => []], ['personIds' => ['x']], ['visibility' => 'PUBLIC']] as $bad) {
            $this->call('POST', '/api/life-events', $this->admin, array_merge($this->birthday($this->person('Other'.random_int(1, 9999)), '--05-05'), $bad));
            self::assertSame(400, $this->code(), json_encode($bad, \JSON_THROW_ON_ERROR));
        }
        self::assertSame(1, $this->rows('life_events'));
    }

    public function testStaleVersionsConflictAndCorrectionsAreAudited(): void
    {
        $person = $this->person('Thandi');
        $id = $this->record($this->birthday($person, '--03-14'));

        $this->call('PUT', "/api/life-events/$id", $this->admin, $this->birthday($person, '--03-15') + ['expectedVersion' => 0]);
        self::assertSame(204, $this->code());
        $this->call('PUT', "/api/life-events/$id", $this->admin, $this->birthday($person, '--03-16') + ['expectedVersion' => 0]);
        self::assertSame(409, $this->code());
        $this->call('PUT', "/api/life-events/$id", $this->admin, $this->birthday($person, '--03-16'));
        self::assertSame(400, $this->code());
        self::assertSame(2, $this->rows('life_events_audit', "target_id = '$id'"));
    }

    public function testTheWeekAndTodayScopesUseTheChurchCalendar(): void
    {
        $this->call('GET', '/api/life-events/upcoming?scope=week', $this->reader);
        $week = $this->json();
        $this->call('GET', '/api/life-events/upcoming?scope=today', $this->reader);
        $today = $this->json();

        self::assertSame('Africa/Johannesburg', $week['timeZone']);
        self::assertSame($today['today'], $today['from']);
        self::assertSame($today['today'], $today['to']);
        self::assertLessThanOrEqual($week['to'], $week['today']);
        self::assertGreaterThanOrEqual($week['from'], $week['today']);
        self::assertSame(6, (int) (new DateTimeImmutable($week['from']))->diff(new DateTimeImmutable($week['to']))->days);
        $this->call('GET', '/api/life-events/upcoming?scope=decade', $this->reader);
        self::assertSame(400, $this->code());
    }

    public function testTypesComeFromDataAndOnlyActiveOnesAreOffered(): void
    {
        $this->call('GET', '/api/life-events/types', $this->reader);
        self::assertSame(['BIRTHDAY', 'MARRIAGE', 'BAPTISM', 'DEDICATION'], array_column($this->json()['items'], 'code'));
        self::assertSame(2, $this->json()['items'][1]['maxParticipants']);

        $this->connection->executeStatement("UPDATE life_event_types SET active = FALSE WHERE code = 'DEDICATION'");
        $this->call('GET', '/api/life-events/types', $this->reader);
        self::assertNotContains('DEDICATION', array_column($this->json()['items'], 'code'));
        $this->call('GET', '/api/life-events/types', $this->stranger);
        self::assertSame(403, $this->code());
    }

    public function testTheRecordsPageListsEveryEventWithFiltersAndPaging(): void
    {
        $a = $this->person('Ana');
        $b = $this->person('Ben');
        $birthday = $this->record($this->birthday($a, '--03-14'));
        $this->record(['typeCode' => 'BAPTISM', 'date' => '2020-06-05', 'personIds' => [$b]]);
        $this->call('POST', "/api/life-events/$birthday/archive", $this->admin, ['expectedVersion' => 0]);

        $this->call('GET', '/api/life-events', $this->reader);
        self::assertSame(2, $this->json()['total']);
        $this->call('GET', '/api/life-events?status=ARCHIVED', $this->reader);
        self::assertSame([$birthday], array_column($this->json()['items'], 'id'));
        $this->call('GET', '/api/life-events?type=BAPTISM&limit=1', $this->reader);
        self::assertSame(['BAPTISM'], array_column($this->json()['items'], 'typeCode'));
        self::assertNull($this->json()['items'][0]['notes']);
        $this->call('GET', '/api/life-events?limit=1&offset=1', $this->reader);
        self::assertCount(1, $this->json()['items']);
        self::assertSame(2, $this->json()['total']);
        foreach (['limit=0', 'limit=101', 'offset=-1', 'status=GONE'] as $bad) {
            $this->call('GET', "/api/life-events?$bad", $this->reader);
            self::assertSame(400, $this->code(), $bad);
        }
        $this->call('GET', '/api/life-events', $this->stranger);
        self::assertSame(403, $this->code());
    }

    public function testSettingsAreReadableByStaffAndChangedOnlyWithTheirOwnPermission(): void
    {
        $this->accountWith('boss', ['life_events.settings.manage', 'life_events.read']);
        $boss = $this->login('boss');

        $this->call('GET', '/api/life-events-settings', $this->reader);
        self::assertSame(200, $this->code());
        self::assertSame(['weekStart' => 1, 'timeZone' => 'Africa/Johannesburg', 'digestEnabled' => false, 'digestSendTime' => '06:00', 'digestTimeZone' => null, 'digestSendEmpty' => false, 'version' => 0], $this->json());

        $this->call('PUT', '/api/life-events-settings', $this->reader, ['weekStart' => 7, 'digestEnabled' => false, 'digestSendTime' => '06:00', 'digestTimeZone' => null, 'digestSendEmpty' => false, 'expectedVersion' => 0]);
        self::assertSame(403, $this->code());
        $this->call('PUT', '/api/life-events-settings', $boss, ['weekStart' => 8, 'digestEnabled' => false, 'digestSendTime' => '06:00', 'digestTimeZone' => null, 'digestSendEmpty' => false, 'expectedVersion' => 0]);
        self::assertSame(400, $this->code());
        $this->call('PUT', '/api/life-events-settings', $boss, ['weekStart' => 7, 'digestEnabled' => false, 'digestSendTime' => '06:00', 'digestTimeZone' => null, 'digestSendEmpty' => false, 'expectedVersion' => 0]);
        self::assertSame(204, $this->code());
        $this->call('PUT', '/api/life-events-settings', $boss, ['weekStart' => 2, 'digestEnabled' => false, 'digestSendTime' => '06:00', 'digestTimeZone' => null, 'digestSendEmpty' => false, 'expectedVersion' => 0]);
        self::assertSame(409, $this->code());

        $this->call('GET', '/api/life-events/upcoming?scope=week', $this->reader);
        self::assertSame(6, (int) (new DateTimeImmutable($this->json()['from']))->diff(new DateTimeImmutable($this->json()['to']))->days);
        self::assertSame('7', (new DateTimeImmutable($this->json()['from']))->format('N'));
        self::assertSame(1, $this->rows('life_events_audit', "action = 'life_event_settings.changed'"));
    }

    public function testTheChurchTimeZoneIsChosenValidatedAndFollowedByEveryoneWhoAsksForToday(): void
    {
        $this->accountWith('boss', ['life_events.settings.manage', 'life_events.read']);
        $boss = $this->login('boss');
        $base = ['weekStart' => 1, 'digestEnabled' => false, 'digestSendTime' => '06:00', 'digestTimeZone' => null, 'digestSendEmpty' => false];

        $this->call('PUT', '/api/life-events-settings', $boss, $base + ['expectedVersion' => 0, 'churchTimeZone' => 'Mars/Olympus']);
        self::assertSame(400, $this->code(), $this->message());
        self::assertSame(0, $this->rows('life_events_audit', "action = 'church_time_zone.changed'"));

        $this->call('PUT', '/api/life-events-settings', $boss, $base + ['expectedVersion' => 0, 'churchTimeZone' => 'Pacific/Auckland']);
        self::assertSame(204, $this->code());
        $this->call('GET', '/api/life-events-settings', $boss);
        self::assertSame('Pacific/Auckland', $this->json()['timeZone']);
        self::assertSame(1, $this->rows('life_events_audit', "action = 'church_time_zone.changed'"));

        $this->call('PUT', '/api/life-events-settings', $boss, $base + ['expectedVersion' => 1, 'weekStart' => 3]);
        self::assertSame(204, $this->code());
        $this->call('GET', '/api/life-events-settings', $boss);
        self::assertSame('Pacific/Auckland', $this->json()['timeZone'], 'leaving the zone out keeps it');
        self::assertSame(1, $this->rows('life_events_audit', "action = 'church_time_zone.changed'"));
    }

    private function person(string $firstName): string
    {
        $this->call('POST', '/api/people', $this->admin, ['person' => ['firstName' => $firstName, 'lastName' => 'Mabasa']]);
        self::assertSame(201, $this->code(), $this->message());

        return (string) $this->json()['id'];
    }

    /** @return array<string, mixed> */
    private function birthday(string $person, string $date): array
    {
        return ['typeCode' => 'BIRTHDAY', 'date' => $date, 'personIds' => [$person], 'requestId' => Uuid::v4()->toRfc4122()];
    }

    /** @param array<string, mixed> $body */
    private function record(array $body): string
    {
        $this->call('POST', '/api/life-events', $this->admin, $body + ['requestId' => Uuid::v4()->toRfc4122()]);
        self::assertSame(201, $this->code(), $this->message());

        return (string) $this->json()['id'];
    }

    private function dateOfBirth(string $person): ?string
    {
        $this->call('GET', "/api/people/$person", $this->admin);

        return $this->json()['details']['dateOfBirth'] ?? null;
    }
}
