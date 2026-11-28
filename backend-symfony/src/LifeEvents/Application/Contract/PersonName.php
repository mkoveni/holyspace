<?php

declare(strict_types=1);

namespace App\LifeEvents\Application\Contract;

final readonly class PersonName
{
    public function __construct(public string $id, public string $name)
    {
    }
}
