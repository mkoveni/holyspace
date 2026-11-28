<?php

declare(strict_types=1);

namespace App\Events\Ticketing\Presentation\Request;

use Symfony\Component\Validator\Constraints as Assert;

/** A signed-in member's order: ticket types and quantities, never an amount, and no captcha (the account is the proof). */
final readonly class MemberTicketOrderRequest
{
    /**
     * @param array<string, mixed>|null $quantities ticket type id => number of tickets
     * @param array<string, mixed>|null $billing    optional invoice details: name, address, vatNumber
     */
    public function __construct(
        #[Assert\NotBlank] #[Assert\Uuid] public ?string $requestId = null,
        #[Assert\NotNull] #[Assert\Count(min: 1, max: 10)] public ?array $quantities = null,
        #[Assert\NotBlank] #[Assert\Length(max: 100)] public ?string $name = null,
        #[Assert\NotBlank] #[Assert\Length(max: 254)] public ?string $email = null,
        #[Assert\Type('array')] public ?array $billing = null,
    ) {
    }
}
