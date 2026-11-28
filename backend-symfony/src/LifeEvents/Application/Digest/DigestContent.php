<?php

declare(strict_types=1);

namespace App\LifeEvents\Application\Digest;

use App\LifeEvents\Application\Contract\Occurrence;
use App\LifeEvents\Application\Contract\PersonName;
use App\Shared\Domain\CalendarDate;
use DateTimeImmutable;

/**
 * The email's subject and body. Built here, not from an editable template, because the body is a list: template
 * variables are inserted as escaped text and cannot hold one. Everything that came from data is HTML-escaped, and
 * private notes are never an input, so they cannot appear.
 */
final readonly class DigestContent
{
    public function __construct(public string $subject, public string $html)
    {
    }

    /** @param list<Occurrence> $items */
    public static function for(CalendarDate $date, array $items): self
    {
        $day = (new DateTimeImmutable($date->iso()))->format('l j F Y');
        $subject = [] === $items ? 'No birthdays or anniversaries today' : sprintf('Birthdays and anniversaries today (%d)', \count($items));
        $html = '<h2>'.self::e($day).'</h2>';
        if ([] === $items) {
            return new self($subject, $html.'<p>There are no birthdays or anniversaries today.</p>');
        }
        $html .= '<ul>';
        foreach ($items as $item) {
            $html .= '<li><strong>'.self::e(implode(' & ', array_map(static fn (PersonName $p): string => $p->name, $item->people))).'</strong> · '.self::e(self::describe($item)).'</li>';
        }

        return new self($subject, $html.'</ul><p>This list is sent only to staff who may see it. Please do not forward it.</p>');
    }

    private static function describe(Occurrence $o): string
    {
        $years = $o->years;
        $text = match ($o->typeCode) {
            'BIRTHDAY' => null !== $years && $years > 0 ? sprintf('birthday, turns %d', $years) : 'birthday',
            'MARRIAGE' => null !== $years && $years > 0 ? sprintf('wedding anniversary, %d %s', $years, 1 === $years ? 'year' : 'years') : 'wedding anniversary',
            default => null !== $years && $years > 0 ? sprintf('%s, %d %s', strtolower($o->typeLabel), $years, 1 === $years ? 'year' : 'years') : strtolower($o->typeLabel),
        };

        return $text;
    }

    private static function e(string $value): string
    {
        return htmlspecialchars($value, \ENT_QUOTES | \ENT_SUBSTITUTE, 'UTF-8');
    }
}
