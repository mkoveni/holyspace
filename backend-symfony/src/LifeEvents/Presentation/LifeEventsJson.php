<?php

declare(strict_types=1);

namespace App\LifeEvents\Presentation;

use App\LifeEvents\Application\Contract\LifeEventView;
use App\LifeEvents\Application\Contract\Occurrence;
use App\LifeEvents\Application\Contract\PersonName;

final class LifeEventsJson
{
    private function __construct()
    {
    }

    /** @return array<string, mixed> */
    public static function view(LifeEventView $v): array
    {
        return [
            'id' => $v->id,
            'typeCode' => $v->typeCode,
            'typeLabel' => $v->typeLabel,
            'date' => $v->date->iso(),
            'yearKnown' => $v->date->isFull(),
            'people' => array_map(self::person(...), $v->people),
            'description' => $v->description,
            'notes' => $v->notes,
            'visibility' => $v->visibility->value,
            'status' => $v->status->value,
            'version' => $v->version,
        ];
    }

    /** @return array<string, mixed> */
    public static function occurrence(Occurrence $o): array
    {
        return [
            'eventId' => $o->eventId,
            'typeCode' => $o->typeCode,
            'typeLabel' => $o->typeLabel,
            'on' => $o->on->iso(),
            'isToday' => $o->isToday,
            'years' => $o->years,
            'people' => array_map(self::person(...), $o->people),
            'description' => $o->description,
        ];
    }

    /** @return array{id: string, name: string} */
    private static function person(PersonName $p): array
    {
        return ['id' => $p->id, 'name' => $p->name];
    }
}
