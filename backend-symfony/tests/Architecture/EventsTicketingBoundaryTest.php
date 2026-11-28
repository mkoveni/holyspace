<?php

declare(strict_types=1);

namespace App\Tests\Architecture;

use PHPUnit\Framework\TestCase;

/** Ticketing depends on the event model, never the other way round (see BoundaryRules::ticketingViolations). */
final class EventsTicketingBoundaryTest extends TestCase
{
    public function testEventsAndTicketingKeepToTheirSideOfTheBoundary(): void
    {
        $violations = [];
        foreach (BoundaryRules::sources(dirname(__DIR__, 2).'/src/Events') as $path => $source) {
            foreach (BoundaryRules::ticketingViolations($path, $source) as $statement) {
                $violations[] = "$path: $statement";
            }
        }

        self::assertSame([], $violations, 'Events imports Ticketing, or Ticketing reaches past the event model\'s Domain and Application\\Contract. Add an Events-owned contract and implement it in Ticketing.');
    }
}
