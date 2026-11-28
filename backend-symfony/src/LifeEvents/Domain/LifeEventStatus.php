<?php

declare(strict_types=1);

namespace App\LifeEvents\Domain;

enum LifeEventStatus: string
{
    case Active = 'ACTIVE';
    case Archived = 'ARCHIVED';
}
