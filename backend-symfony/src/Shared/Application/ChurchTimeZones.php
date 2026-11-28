<?php

declare(strict_types=1);

namespace App\Shared\Application;

use DateTimeImmutable;

/** The church's chosen time zone. Absent until someone sets it; the deployment default applies meanwhile. */
interface ChurchTimeZones
{
    public function chosen(): ?string;

    /** @param string $zone a valid IANA identifier */
    public function choose(string $zone, string $actorId, DateTimeImmutable $now): void;
}
