<?php

declare(strict_types=1);

namespace App\Tests\Communications\Infrastructure;

use App\Communications\Application\Contract\DeliveryAttachment;
use App\Communications\Application\Contract\DeliverySnapshot;
use App\Communications\Infrastructure\MailerEmailTransport;
use App\Events\Ticketing\Application\TicketInvoicePdf;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Mailer\Mailer;
use Symfony\Component\Mailer\Transport;

/**
 * Sends a real message, with an invoice PDF, over SMTP to the local Mailpit and reads it back from Mailpit's API. Runs inside
 * the compose network (`make test-serial ARGS="--filter MailpitDeliveryTest"`); anywhere Mailpit is not reachable it is skipped.
 */
final class MailpitDeliveryTest extends TestCase
{
    private const string API = 'http://mailpit:8025/api/v1';

    protected function setUp(): void
    {
        if (false === @file_get_contents(self::API.'/info', false, stream_context_create(['http' => ['timeout' => 2]]))) {
            self::markTestSkipped('Mailpit is not reachable.');
        }
    }

    /** @return array<string, mixed> */
    private function api(string $path, string $method = 'GET', ?string $body = null): array
    {
        $http = ['method' => $method, 'timeout' => 5];
        if (null !== $body) {
            $http += ['header' => 'Content-Type: application/json', 'content' => $body];
        }
        $raw = file_get_contents(self::API.$path, false, stream_context_create(['http' => $http]));

        return \is_string($raw) ? (array) json_decode($raw, true) : [];
    }

    public function testAnInvoiceEmailArrivesInMailpitWithItsPdfIntact(): void
    {
        $recipient = 'buyer-'.bin2hex(random_bytes(4)).'@example.org';
        $pdf = TicketInvoicePdf::render([
            'number' => 'INV-2026-000001', 'title' => 'Invoice', 'issuedOn' => '2026-11-14',
            'issuer' => ['legalName' => 'Divine Community Space', 'address' => '1 Church Rd, Pretoria', 'registrationNumber' => '2020/1/08', 'npoNumber' => '123-456', 'vatNumber' => ''],
            'buyer' => ['name' => 'Thandi Mabasa', 'address' => '', 'vatNumber' => ''],
            'lines' => [
                ['description' => 'Conference · General (14 Dec 2026)', 'quantity' => 2, 'unitMinor' => 20000, 'lineMinor' => 40000],
                ['description' => 'Card processing fee', 'quantity' => 1, 'unitMinor' => 1406, 'lineMinor' => 1406],
            ],
            'subtotalMinor' => 40000, 'feeMinor' => 1406, 'vatMinor' => 0, 'vatRateBp' => 0, 'totalMinor' => 41406, 'creditNotes' => [],
        ]);
        $id = '22222222-2222-4222-8222-222222222222';
        $now = new DateTimeImmutable('2026-11-14T10:00:00Z');
        $delivery = new DeliverySnapshot($id, 'c', null, null, $recipient, 'Your tickets', '<p>Thank you, your invoice is attached.</p>', str_repeat('a', 64), 'a', $now, $now, 'SENDING', 1, '<'.$id.'@onechurch.delivery>', 'attempt', $now, null, '', false, 1, 'text/html');
        $transport = new MailerEmailTransport(new Mailer(Transport::fromDsn('smtp://mailpit:1025')), true, true, 'no-reply@onechurch.test', 'smtp://mailpit:1025', new \App\Tests\Communications\Support\FixedBranding(), new \App\Communications\Application\EmailFrame());

        $result = $transport->send($delivery->withAttachments([new DeliveryAttachment('invoice-INV-2026-000001.pdf', 'application/pdf', $pdf)]));
        self::assertSame(['SENT', true], [$result->status, $result->captured]);

        $found = $this->api('/search?query='.rawurlencode('to:'.$recipient));
        self::assertSame(1, $found['messages_count'] ?? 0, 'Mailpit holds the message');
        $summary = $found['messages'][0];
        self::assertSame(1, $summary['Attachments']);
        $message = $this->api('/message/'.$summary['ID']);
        self::assertSame('invoice-INV-2026-000001.pdf', $message['Attachments'][0]['FileName']);
        self::assertSame('application/pdf', $message['Attachments'][0]['ContentType']);
        $part = (string) file_get_contents(self::API.'/message/'.$summary['ID'].'/part/'.$message['Attachments'][0]['PartID']);
        self::assertSame($pdf, $part, 'the PDF Mailpit stored is byte-for-byte the one that was sent');

        // Only this test's message: the inbox is shared with whoever is developing against it.
        $this->api('/messages', 'DELETE', json_encode(['IDs' => [$summary['ID']]], \JSON_THROW_ON_ERROR));
        self::assertSame(0, $this->api('/search?query='.rawurlencode('to:'.$recipient))['messages_count'] ?? 1);
    }
}
