<?php

declare(strict_types=1);

namespace App\LifeEvents\Presentation\Request;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class SettingsRequest
{
    public function __construct(
        #[Assert\Range(min: 1, max: 7)] public int $weekStart,
        public bool $digestEnabled,
        #[Assert\Regex('/\A([01]\d|2[0-3]):[0-5]\d\z/')] public string $digestSendTime,
        #[Assert\Length(max: 60)] public ?string $digestTimeZone,
        public bool $digestSendEmpty,
        #[Assert\PositiveOrZero] public int $expectedVersion,
        #[Assert\Length(min: 1, max: 64)] public ?string $churchTimeZone = null,
    ) {
    }
}
