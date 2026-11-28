<?php

declare(strict_types=1);

namespace App\LifeEvents\Domain;

use App\Shared\Domain\ContextException;
use App\Shared\Domain\ErrorKind;

/** Every LifeEvents failure: INVALID 400, MISSING 404, CONFLICT 409. */
final class LifeEventException extends ContextException
{
    public static function invalid(string $message): self
    {
        return new self(ErrorKind::Invalid, $message);
    }

    public static function conflict(string $message): self
    {
        return new self(ErrorKind::Conflict, $message);
    }

    public static function missing(string $what): self
    {
        return new self(ErrorKind::NotFound, $what.' was not found.');
    }
}
