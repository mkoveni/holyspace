<?php

declare(strict_types=1);

namespace App\Communications\Presentation\Request;

use Symfony\Component\Validator\Constraints as Assert;

/** The header and footer fields as typed; the domain validates their content. */
final readonly class EmailBrandingRequest
{
    public function __construct(
        public ?string $appName = null,
        public ?string $logoUrl = null,
        public ?string $tagline = null,
        public ?string $accentColor = null,
        public ?string $headerStyle = null,
        public ?string $footerText = null,
        #[Assert\PositiveOrZero] public int $expectedVersion = 0,
    ) {
    }
}
