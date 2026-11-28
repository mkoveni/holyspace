<?php

declare(strict_types=1);

namespace App\LifeEvents\Application;

use App\LifeEvents\Domain\LifeEventException;
use App\People\Application\Contract\PersonDirectory;

/** Locks the people an event names, in id order, and refuses anyone who does not exist. Deceased
 * and archived people stay valid (history), and the views simply leave them out. */
final readonly class PersonChecks
{
    public function __construct(private PersonDirectory $people)
    {
    }

    /** @param list<string> $personIds */
    public function lockAll(array $personIds): void
    {
        $sorted = array_map('strtolower', $personIds);
        sort($sorted);
        foreach ($sorted as $id) {
            $entry = $this->people->lock($id);
            if (null === $entry) {
                throw LifeEventException::invalid('Choose people who exist.');
            }
        }
    }
}
