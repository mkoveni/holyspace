<?php

declare(strict_types=1);

namespace App\LifeEvents\Application\Command\RetryDigestDelivery;

use App\Shared\Application\Command;

/** @implements Command<null> */
final readonly class RetryDigestDeliveryCommand implements Command
{
    public function __construct(public string $digestId)
    {
    }
}
