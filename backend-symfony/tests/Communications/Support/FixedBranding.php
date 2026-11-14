<?php

declare(strict_types=1);

namespace App\Tests\Communications\Support;

use App\Communications\Application\Contract\EmailBrandings;
use App\Communications\Domain\EmailBranding;
use DateTimeImmutable;

final class FixedBranding implements EmailBrandings
{
    public function __construct(private EmailBranding $branding = new EmailBranding('Grace Chapel', 'https://cdn.example.org/logo.png', 'Together', '#1B6B55', 'BRAND', 'Grace Chapel, 1 Main Road', 0))
    {
    }

    public function current(): EmailBranding
    {
        return $this->branding;
    }

    public function replace(EmailBranding $branding, int $expectedVersion, string $actor, DateTimeImmutable $at): bool
    {
        $this->branding = $branding;

        return true;
    }
}
