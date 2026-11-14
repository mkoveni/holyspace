<?php

declare(strict_types=1);

namespace App\Tests\Communications\Presentation;

use App\Tests\Support\IdentityApiTestCase;

final class EmailBrandingApiTest extends IdentityApiTestCase
{
    private string $admin;
    private string $reader;

    protected function setUp(): void
    {
        parent::setUp();
        $this->account('admin', administrator: true);
        $this->admin = $this->login('admin');
        $this->accountWith('reader', ['communications.templates.read']);
        $this->reader = $this->login('reader');
    }

    /** @return array<string, mixed> */
    private function branding(string $name = 'Grace Chapel'): array
    {
        return ['appName' => $name, 'logoUrl' => 'https://cdn.example.org/logo.png', 'tagline' => 'Together', 'accentColor' => '#a33b20', 'headerStyle' => 'LIGHT', 'footerText' => '1 Main Road', 'expectedVersion' => 0];
    }

    public function testReadersSeeTheDefaultAndOnlyManagersChangeIt(): void
    {
        $this->call('GET', '/api/communications/branding', $this->reader);
        self::assertSame(200, $this->code());
        self::assertSame(['OneChurch', 0], [$this->json()['appName'], $this->json()['version']]);

        $this->call('PUT', '/api/communications/branding', $this->reader, $this->branding());
        self::assertSame(403, $this->code());

        $this->call('PUT', '/api/communications/branding', $this->admin, $this->branding());
        self::assertSame(200, $this->code(), $this->message());
        self::assertSame(1, $this->json()['version']);

        $this->call('GET', '/api/communications/branding', $this->reader);
        self::assertSame(['Grace Chapel', '#A33B20', 'LIGHT', 1], [$this->json()['appName'], $this->json()['accentColor'], $this->json()['headerStyle'], $this->json()['version']]);
    }

    public function testAStaleVersionAndInvalidValuesAreRefused(): void
    {
        $this->call('PUT', '/api/communications/branding', $this->admin, $this->branding());
        $this->call('PUT', '/api/communications/branding', $this->admin, $this->branding('Other'));
        self::assertSame(409, $this->code());

        $this->call('PUT', '/api/communications/branding', $this->admin, ['logoUrl' => 'http://insecure.example.org/l.png'] + $this->branding() + ['expectedVersion' => 1]);
        self::assertSame(400, $this->code(), $this->message());
    }

    public function testPreviewFramesASampleWithUnsavedBranding(): void
    {
        $this->call('POST', '/api/communications/branding/preview', $this->reader, $this->branding('Preview Church'));

        self::assertSame(200, $this->code(), $this->message());
        self::assertStringContainsString('Preview Church', $this->json()['html']);
        $this->call('GET', '/api/communications/branding', $this->reader);
        self::assertSame('OneChurch', $this->json()['appName']);
    }

    public function testTemplatePreviewIncludesTheFramedEmail(): void
    {
        $this->call('POST', '/api/communications/templates/preview', $this->reader, ['subject' => 'Hi {{name}}', 'html' => '<p>Hello {{name}}</p>', 'variables' => ['name'], 'values' => ['name' => 'Grace']]);

        self::assertSame(200, $this->code(), $this->message());
        self::assertStringContainsString('OneChurch', $this->json()['framedHtml']);
        self::assertStringContainsString('Hello Grace', $this->json()['framedHtml']);
    }
}
