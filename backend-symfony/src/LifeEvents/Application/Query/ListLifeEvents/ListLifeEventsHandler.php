<?php

declare(strict_types=1);

namespace App\LifeEvents\Application\Query\ListLifeEvents;

use App\LifeEvents\Application\Contract\LifeEventReader;
use App\LifeEvents\Application\LifeEventAccess;
use App\LifeEvents\Application\ViewBuilder;
use App\LifeEvents\Domain\LifeEventException;

final readonly class ListLifeEventsHandler
{
    private const int MAX_PAGE = 100;

    public function __construct(private LifeEventAccess $access, private LifeEventReader $events, private ViewBuilder $views)
    {
    }

    public function handle(ListLifeEventsQuery $q): LifeEventPage
    {
        $this->access->read();
        if ($q->limit < 1 || $q->limit > self::MAX_PAGE || $q->offset < 0) {
            throw LifeEventException::invalid('Page size must be 1 to 100 and the offset cannot be negative.');
        }
        if (null !== $q->status && !\in_array(strtoupper($q->status), ['ACTIVE', 'ARCHIVED'], true)) {
            throw LifeEventException::invalid('Status must be ACTIVE or ARCHIVED.');
        }
        $restricted = $this->access->canReadNotes();

        return new LifeEventPage(
            $this->views->build($this->events->search($q->typeCode, $q->status, $restricted, $q->limit, $q->offset)),
            $this->events->count($q->typeCode, $q->status, $restricted),
        );
    }
}
