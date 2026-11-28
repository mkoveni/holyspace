<?php

declare(strict_types=1);

namespace App\LifeEvents\Domain\Repository;

use App\LifeEvents\Domain\LifeEventSettings;

interface SettingsRepository
{
    public function findForUpdate(): LifeEventSettings;

    /** @throws \App\LifeEvents\Domain\LifeEventException conflict when the stored version moved on */
    public function save(LifeEventSettings $settings): void;
}
