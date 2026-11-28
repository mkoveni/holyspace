<?php

declare(strict_types=1);

namespace App\LifeEvents\Presentation\Request;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class LifeEventRequest
{
    /** @param list<string> $personIds the subject first; a second id is the spouse */
    public function __construct(
        #[Assert\Length(max: 40)] public ?string $typeCode = null,
        #[Assert\NotBlank, Assert\Length(max: 10)] public string $date = '',
        #[Assert\Count(min: 1, max: 2), Assert\All(constraints: [new Assert\Uuid()])] public array $personIds = [],
        #[Assert\Length(max: 300)] public string $description = '',
        #[Assert\Length(max: 2000)] public ?string $notes = null,
        #[Assert\Choice(choices: ['STAFF', 'RESTRICTED'])] public ?string $visibility = null,
        #[Assert\Uuid] public ?string $requestId = null,
        #[Assert\PositiveOrZero] public ?int $expectedVersion = null,
    ) {
    }
}
