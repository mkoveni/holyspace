<?php

declare(strict_types=1);

namespace App\Tests\LifeEvents\Presentation;

use App\Communications\Application\Contract\DeliveryReader;
use App\Communications\Application\Contract\DeliverySnapshot;
use App\Communications\Application\DeliveryProcessor;
use App\LifeEvents\Application\Command\RecordDigestFailure\RecordDigestFailureCommand;
use App\LifeEvents\Infrastructure\Console\SendDailyDigestConsoleCommand;
use App\Shared\Application\CommandBus;
use App\Shared\Domain\CalendarDate;
use App\Tests\Support\IdentityApiTestCase;
use App\Tests\Support\RecordingEmailTransport;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Uid\Uuid;

final class DailyDigestTest extends IdentityApiTestCase
{
    private string $manager;
    private string $recipientId;
    private string $today = '';
    private string $outcome = 'SENT';

    /** @var list<DeliverySnapshot> */
    private array $sent = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->accountWith('keeper', ['people.manage', 'people.read', 'life_events.manage', 'life_events.read', 'life_events.notes.read', 'life_events.settings.manage']);
        $this->manager = $this->login('keeper');
        $this->recipientId = $this->accountWith('pastor', ['life_events.read', 'life_events.digest.receive']);
        $this->call('GET', '/api/life-events/upcoming?scope=today', $this->manager);
        $this->today = (string) $this->json()['today'];
    }

    public function testTheDigestIsQueuedOnceSentOnceAndNeverLeaksNotes(): void
    {
        $this->enable();
        $this->birthdayToday('Thandi', notes: 'Counselling in 2009');

        self::assertStringContainsString('1 recipients', $this->runDigest());
        $digest = $this->digest('pastor');
        self::assertSame('QUEUED', $digest['outcome']);
        self::assertSame(1, $digest['eventCount']);
        // A second and third run in the same day add nothing.
        $this->runDigest();
        $this->runDigest();
        self::assertSame(1, $this->rows('life_event_digests'));

        $this->deliver();
        self::assertCount(1, $this->sent);
        $mail = $this->sent[0];
        self::assertSame('pastor@example.test', $mail->recipient);
        self::assertStringContainsString('Thandi Mabasa', $mail->body);
        self::assertStringNotContainsString('Counselling', $mail->body);
        self::assertSame('Birthdays and anniversaries today (1)', $mail->subject);
        self::assertContains($this->deliveryStatus($digest['id']), ['SENT', 'ACCEPTED', 'DELIVERED']);
    }

    public function testNothingHappensWhileTheDigestIsOff(): void
    {
        $this->birthdayToday('Thandi');

        $this->runDigest();
        self::assertSame(0, $this->rows('life_event_digests'));
    }

    public function testAnEmptyDayIsSkippedUnlessEmptyDaysAreEnabled(): void
    {
        $this->enable();
        $this->runDigest();
        self::assertSame('SKIPPED_EMPTY', $this->digest('pastor')['outcome']);
        $this->deliver();
        self::assertSame([], $this->sent);

        $this->connection->executeStatement('DELETE FROM life_event_digests');
        $this->enable(sendEmpty: true, version: 1);
        $this->runDigest();
        self::assertSame('QUEUED', $this->digest('pastor')['outcome']);
        $this->deliver();
        self::assertSame('No birthdays or anniversaries today', $this->sent[0]->subject);
    }

    public function testEachRecipientSeesOnlyWhatTheyMaySee(): void
    {
        $this->accountWith('trusted', ['life_events.read', 'life_events.digest.receive', 'life_events.notes.read']);
        $this->accountWith('nolist', ['life_events.digest.receive']);
        $this->enable();
        $open = $this->birthdayToday('Thandi');
        $this->birthdayToday('Secret', visibility: 'RESTRICTED');

        $this->runDigest();
        self::assertSame(1, $this->digest('pastor')['eventCount']);
        self::assertSame(2, $this->digest('trusted')['eventCount']);
        self::assertSame('SKIPPED_NO_ACCESS', $this->digest('nolist')['outcome']);
        self::assertNotSame('', $open);
        $this->deliver();
        $bodies = [];
        foreach ($this->sent as $mail) {
            $bodies[$mail->recipient] = $mail->body;
        }
        self::assertCount(2, $bodies);
        self::assertStringNotContainsString('Secret', $bodies['pastor@example.test']);
        self::assertStringContainsString('Secret', $bodies['trusted@example.test']);
        self::assertArrayNotHasKey('nolist@example.test', $bodies);
    }

    public function testAPersonsNameIsEscapedInTheEmail(): void
    {
        $this->enable();
        $this->call('POST', '/api/people', $this->manager, ['person' => ['firstName' => '<b>Evil</b>', 'lastName' => 'O\'Neil']]);
        $person = (string) $this->json()['id'];
        $this->call('POST', '/api/life-events', $this->manager, ['requestId' => Uuid::v4()->toRfc4122(), 'typeCode' => 'BIRTHDAY', 'date' => '--'.substr($this->today, 5), 'personIds' => [$person]]);
        self::assertSame(201, $this->code());

        $this->runDigest();
        $this->deliver();
        self::assertStringContainsString('&lt;b&gt;Evil&lt;/b&gt;', $this->sent[0]->body);
        self::assertStringNotContainsString('<b>Evil', $this->sent[0]->body);
    }

    public function testADefiniteFailureIsRetriedTwiceThenLeftForAnOperator(): void
    {
        $this->enable();
        $this->birthdayToday('Thandi');
        $this->outcome = 'FAILED';

        $this->runDigest();
        $this->deliver();
        self::assertSame('FAILED', $this->deliveryStatus($this->digest('pastor')['id']));

        for ($i = 0; $i < 6; ++$i) {
            $this->runDigest();
            $this->deliver();
        }
        // The first send plus two automatic retries (Communications allows three attempts), never more.
        self::assertCount(3, $this->sent);
        self::assertSame(2, $this->digest('pastor')['retries']);
        self::assertSame('FAILED', $this->digest('pastor')['deliveryStatus']);
    }

    public function testAFailureThenSuccessEndsInOneDeliveredEmail(): void
    {
        $this->enable();
        $this->birthdayToday('Thandi');
        $this->outcome = 'FAILED';
        $this->runDigest();
        $this->deliver();

        $this->outcome = 'SENT';
        $this->runDigest();
        $this->deliver();
        $this->runDigest();
        $this->deliver();

        self::assertCount(2, $this->sent);
        self::assertSame(1, $this->digest('pastor')['retries']);
    }

    public function testAnUncertainSendIsNeverSentAgain(): void
    {
        $this->enable();
        $this->birthdayToday('Thandi');
        $this->outcome = 'UNKNOWN';

        $this->runDigest();
        $this->deliver();
        $this->runDigest();
        $this->deliver();

        self::assertCount(1, $this->sent);
        self::assertSame(0, $this->digest('pastor')['retries']);
    }

    public function testALostPermissionBlocksTheSendInsteadOfLeakingTheList(): void
    {
        $this->enable();
        $this->birthdayToday('Thandi');
        $this->runDigest();

        $this->connection->executeStatement('DELETE FROM user_roles WHERE user_id = ?', [$this->recipientId]);
        $this->deliver();

        self::assertSame([], $this->sent);
        self::assertSame('BLOCKED', $this->deliveryStatus($this->digest('pastor')['id']));
    }

    public function testASwitchedOffDigestIsNotSentEvenIfAlreadyQueued(): void
    {
        $this->enable();
        $this->birthdayToday('Thandi');
        $this->runDigest();
        $this->connection->executeStatement('UPDATE life_event_settings SET digest_enabled = FALSE');

        $this->deliver();

        self::assertSame([], $this->sent);
    }

    public function testRepeatedQueueFailuresStopAfterTheLimitAndStayVisible(): void
    {
        $this->enable();
        $bus = self::getContainer()->get(CommandBus::class);
        \assert($bus instanceof CommandBus);
        $date = CalendarDate::parse($this->today);
        for ($i = 0; $i < 3; ++$i) {
            $bus->dispatch(new RecordDigestFailureCommand($date, $this->recipientId, 'TestFailure'));
        }

        $row = $this->digest('pastor');
        self::assertSame('QUEUE_FAILED', $row['outcome']);
        self::assertSame(3, $row['retries']);
        // Three tries are used up, so the next run leaves the recipient for an operator.
        self::assertStringNotContainsString('1 recipients', $this->runDigest());
        self::assertSame(3, $this->digest('pastor')['retries']);
    }

    public function testTheLogNeedsTheSettingsPermissionAndShowsNoAddressOrText(): void
    {
        $this->enable();
        $this->birthdayToday('Thandi');
        $this->runDigest();

        $this->call('GET', '/api/life-events-digests', $this->login('pastor'));
        self::assertSame(403, $this->code());
        $this->call('GET', '/api/life-events-digests', $this->manager);
        self::assertSame(200, $this->code());
        $item = $this->json()['items'][0];
        self::assertSame('Pastor', $item['recipient']);
        self::assertSame('QUEUED', $item['outcome']);
        self::assertSame('QUEUED', $item['deliveryStatus']);
        self::assertStringNotContainsString('example.test', (string) json_encode($item, \JSON_THROW_ON_ERROR));
        $this->call('GET', '/api/life-events-digests?date=nope', $this->manager);
        self::assertSame(400, $this->code());
    }

    public function testTheScheduleIsValidatedBeforeItIsSaved(): void
    {
        $base = ['weekStart' => 1, 'digestEnabled' => true, 'digestSendTime' => '06:00', 'digestTimeZone' => null, 'digestSendEmpty' => false, 'expectedVersion' => 0];
        foreach ([['digestSendTime' => '6am'], ['digestSendTime' => '24:00'], ['digestTimeZone' => 'Mars/Olympus'], ['weekStart' => 9]] as $bad) {
            $this->call('PUT', '/api/life-events-settings', $this->manager, $bad + $base);
            self::assertSame(400, $this->code(), json_encode($bad, \JSON_THROW_ON_ERROR));
        }
        $this->call('PUT', '/api/life-events-settings', $this->manager, ['digestTimeZone' => 'Europe/London', 'digestSendTime' => '07:30'] + $base);
        self::assertSame(204, $this->code());
        $this->call('GET', '/api/life-events-settings', $this->manager);
        self::assertSame(['digestEnabled' => true, 'digestSendTime' => '07:30', 'digestTimeZone' => 'Europe/London', 'digestSendEmpty' => false], array_intersect_key($this->json(), array_flip(['digestEnabled', 'digestSendTime', 'digestTimeZone', 'digestSendEmpty'])));
    }

    private function enable(bool $sendEmpty = false, int $version = 0): void
    {
        $this->call('PUT', '/api/life-events-settings', $this->manager, [
            'weekStart' => 1, 'digestEnabled' => true, 'digestSendTime' => '00:00', 'digestTimeZone' => null, 'digestSendEmpty' => $sendEmpty, 'expectedVersion' => $version,
        ]);
        self::assertSame(204, $this->code());
    }

    private function birthdayToday(string $firstName, ?string $notes = null, string $visibility = 'STAFF'): string
    {
        $this->call('POST', '/api/people', $this->manager, ['person' => ['firstName' => $firstName, 'lastName' => 'Mabasa']]);
        $person = (string) $this->json()['id'];
        $body = ['requestId' => Uuid::v4()->toRfc4122(), 'typeCode' => 'BIRTHDAY', 'date' => '--'.substr($this->today, 5), 'personIds' => [$person], 'visibility' => $visibility];
        if (null !== $notes) {
            $body['notes'] = $notes;
        }
        $this->call('POST', '/api/life-events', $this->manager, $body);
        self::assertSame(201, $this->code());

        return (string) $this->json()['id'];
    }

    private function runDigest(): string
    {
        $command = self::getContainer()->get(SendDailyDigestConsoleCommand::class);
        \assert($command instanceof SendDailyDigestConsoleCommand);
        $tester = new CommandTester($command);
        $tester->execute([]);

        return $tester->getDisplay();
    }

    /** @return array<string, mixed> the operator log entry of the given account name */
    private function digest(string $username): array
    {
        $this->call('GET', '/api/life-events-digests?date='.$this->today, $this->manager);
        self::assertSame(200, $this->code());
        foreach ($this->json()['items'] as $item) {
            if (ucfirst($username) === $item['recipient']) {
                return $item;
            }
        }
        self::fail("No digest for $username.");
    }

    private function deliveryStatus(string $digestId): string
    {
        $reader = self::getContainer()->get(DeliveryReader::class);
        \assert($reader instanceof DeliveryReader);

        return $reader->summaries([$digestId])[$digestId]->status ?? 'NONE';
    }

    private function transport(): RecordingEmailTransport
    {
        $transport = self::getContainer()->get(RecordingEmailTransport::class);
        \assert($transport instanceof RecordingEmailTransport);

        return $transport;
    }

    /**
     * Sends what is waiting, the way the worker does. Every HTTP request reboots the kernel and recreates the transport
     * double, so it is switched on just before sending and what it sent is kept here.
     */
    private function deliver(): int
    {
        $transport = $this->transport();
        $transport->reset();
        $transport->enabled = true;
        $transport->outcome = $this->outcome;
        $attempted = $this->processor()->runDue();
        array_push($this->sent, ...$transport->sent);

        return $attempted;
    }

    private function processor(): DeliveryProcessor
    {
        $processor = self::getContainer()->get(DeliveryProcessor::class);
        \assert($processor instanceof DeliveryProcessor);

        return $processor;
    }
}
