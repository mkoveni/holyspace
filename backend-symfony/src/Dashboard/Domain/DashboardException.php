<?php

declare(strict_types=1);

namespace App\Dashboard\Domain;

use App\Shared\Domain\ContextException;
use App\Shared\Domain\ErrorKind;

final class DashboardException extends ContextException
{
    public static function invalid(string $message): self
    {
        return new self(ErrorKind::Invalid, $message);
    }
}
