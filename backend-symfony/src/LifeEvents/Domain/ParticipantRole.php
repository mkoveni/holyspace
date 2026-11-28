<?php

declare(strict_types=1);

namespace App\LifeEvents\Domain;

enum ParticipantRole: string
{
    case Subject = 'SUBJECT';
    case Spouse = 'SPOUSE';
}
