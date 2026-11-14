<?php

declare(strict_types=1);

namespace App\Communications\Application\Command\UpdateEmailBranding;

use App\Communications\Domain\EmailBranding;
use App\Shared\Application\Command;

/** @implements Command<int> the new branding version */
final readonly class UpdateEmailBrandingCommand implements Command
{
    public function __construct(public string $actorId, public int $expectedVersion, public EmailBranding $branding)
    {
    }
}
