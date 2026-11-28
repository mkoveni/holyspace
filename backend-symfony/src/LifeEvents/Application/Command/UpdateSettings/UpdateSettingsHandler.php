<?php

declare(strict_types=1);

namespace App\LifeEvents\Application\Command\UpdateSettings;

use App\LifeEvents\Application\LifeEventAccess;
use App\LifeEvents\Domain\LifeEventException;
use App\LifeEvents\Domain\Repository\LifeEventRepository;
use App\LifeEvents\Domain\Repository\SettingsRepository;
use App\Shared\Application\ChurchCalendar;
use App\Shared\Application\ChurchTimeZones;
use App\Shared\Application\CommandHandler;
use DateTimeZone;
use Exception;
use Psr\Clock\ClockInterface;

final readonly class UpdateSettingsHandler implements CommandHandler
{
    public function __construct(
        private LifeEventAccess $access,
        private SettingsRepository $settings,
        private LifeEventRepository $events,
        private ClockInterface $clock,
        private ChurchCalendar $calendar,
        private ChurchTimeZones $zones,
    ) {
    }

    public function handle(UpdateSettingsCommand $c): void
    {
        $this->access->manageSettings($c->actorId);
        $now = $this->clock->now();
        $this->settings->save($this->settings->findForUpdate()->change($c->weekStart, $c->digest, $c->actorId, $c->expectedVersion, $now));
        $this->events->audit($c->actorId, 'life_event_settings.changed', 'settings', $now);
        if (null !== $c->churchTimeZone && $c->churchTimeZone !== $this->calendar->timeZone()) {
            $this->zones->choose($this->validZone($c->churchTimeZone), $c->actorId, $now);
            $this->events->audit($c->actorId, 'church_time_zone.changed', 'settings', $now);
        }
    }

    private function validZone(string $zone): string
    {
        try {
            return new DateTimeZone($zone)->getName();
        } catch (Exception) {
            throw LifeEventException::invalid('That is not a known time zone.');
        }
    }
}
