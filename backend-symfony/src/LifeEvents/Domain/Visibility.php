<?php

declare(strict_types=1);

namespace App\LifeEvents\Domain;

/** STAFF: anyone who may read life events. RESTRICTED: only those who may also read private notes. */
enum Visibility: string
{
    case Staff = 'STAFF';
    case Restricted = 'RESTRICTED';
}
