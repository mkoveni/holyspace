<?php

declare(strict_types=1);

namespace App\LifeEvents\Application\Query\GetSettings;

use App\LifeEvents\Application\Contract\SettingsReader;
use App\LifeEvents\Application\Contract\SettingsView;
use App\LifeEvents\Application\LifeEventAccess;
use App\Shared\Application\ChurchCalendar;

final readonly class GetSettingsHandler
{
    public function __construct(private LifeEventAccess $access, private SettingsReader $settings, private ChurchCalendar $calendar)
    {
    }

    public function handle(): SettingsView
    {
        $this->access->read();

        return new SettingsView($this->settings->weekStart(), $this->calendar->timeZone(), $this->settings->digest(), $this->settings->version());
    }
}
