<?php

declare(strict_types=1);

namespace App\LifeEvents\Application\Query\GetLifeEvent;

final readonly class GetLifeEventQuery
{
    public function __construct(public string $id)
    {
    }
}
