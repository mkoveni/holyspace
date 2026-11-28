<?php

declare(strict_types=1);

namespace App\Events\Ticketing\Infrastructure;

use App\Communications\Application\Contract\TemplatePublicationPolicy;
use App\Events\Ticketing\Application\TicketEmails;

/** The tickets email must keep everything a buyer needs at the door: who, which event, when, where and the link to the tickets. */
final readonly class TicketTemplatePolicy implements TemplatePublicationPolicy
{
    private const array REQUIRED = ['name', 'event', 'startsAt', 'timeZone', 'venue', 'link'];

    public function violation(string $key, string $subject, string $html, array $variables): ?string
    {
        if (TicketEmails::TEMPLATE !== $key) {
            return null;
        }
        foreach (self::REQUIRED as $variable) {
            if (!\in_array($variable, $variables, true) || !str_contains($subject.$html, '{{'.$variable.'}}')) {
                return 'The tickets template must retain name, event, startsAt, timeZone, venue and link variables.';
            }
        }

        return null;
    }
}
