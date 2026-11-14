<?php

declare(strict_types=1);

namespace App\Communications\Infrastructure\Persistence;

use App\Communications\Application\Contract\EmailBrandings;
use App\Communications\Domain\EmailBranding;
use App\Shared\Infrastructure\Persistence\Timestamps;
use DateTimeImmutable;
use Doctrine\DBAL\Connection;

final readonly class DbalEmailBrandingStore implements EmailBrandings
{
    public function __construct(private Connection $connection)
    {
    }

    public function current(): EmailBranding
    {
        $row = $this->connection->fetchAssociative('SELECT * FROM communication_email_branding WHERE id = 1');
        if (false === $row) {
            return EmailBranding::defaults();
        }

        return new EmailBranding($row['app_name'], $row['logo_url'], $row['tagline'], $row['accent_color'], $row['header_style'], $row['footer_text'], (int) $row['version']);
    }

    public function replace(EmailBranding $branding, int $expectedVersion, string $actor, DateTimeImmutable $at): bool
    {
        $values = [
            'name' => $branding->appName, 'logo' => $branding->logoUrl, 'tagline' => $branding->tagline, 'accent' => $branding->accentColor,
            'style' => $branding->headerStyle, 'footer' => $branding->footerText, 'actor' => $actor, 'at' => Timestamps::toDatabase($at),
        ];
        $changed = $this->connection->executeStatement(
            'UPDATE communication_email_branding SET app_name = :name, logo_url = :logo, tagline = :tagline, accent_color = :accent, header_style = :style, footer_text = :footer, version = version + 1, updated_by = :actor, updated_at = :at WHERE id = 1 AND version = :expected',
            $values + ['expected' => $expectedVersion],
        );

        return 1 === $changed;
    }
}
