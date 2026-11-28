<?php

declare(strict_types=1);

namespace App\Events\Ticketing\Application;

use App\Shared\Application\SimplePdf;

/**
 * Lays out the stored invoice snapshot (TicketInvoices::documentsOf) as a PDF. It only formats: nothing is recomputed, so the
 * file always agrees with the document the buyer sees on the wallet page.
 */
final class TicketInvoicePdf
{
    private const int LEFT = SimplePdf::MARGIN;
    private const int RIGHT = 545;
    private const int QTY = 360;
    private const int UNIT = 450;

    private function __construct()
    {
    }

    /** @param array<string, mixed> $doc the shape returned by TicketInvoices::documentsOf */
    public static function render(array $doc): string
    {
        $pdf = new SimplePdf();
        /** @var array{legalName: string, address: string, registrationNumber: string, npoNumber: string, vatNumber: string} $issuer */
        $issuer = $doc['issuer'];
        /** @var array{name: string, address: string, vatNumber: string} $buyer */
        $buyer = $doc['buyer'];

        $pdf->text('' !== $issuer['legalName'] ? $issuer['legalName'] : 'Invoice', self::LEFT, 16, true);
        $pdf->right((string) $doc['title'], self::RIGHT, 16, true);
        $pdf->down(18);
        foreach (['' !== $issuer['address'] ? $issuer['address'] : null, '' !== $issuer['registrationNumber'] ? 'Registration no. '.$issuer['registrationNumber'] : null, '' !== $issuer['npoNumber'] ? 'NPO no. '.$issuer['npoNumber'] : null, '' !== $issuer['vatNumber'] ? 'VAT no. '.$issuer['vatNumber'] : null] as $line) {
            if (null !== $line) {
                $pdf->text($line, self::LEFT, 9);
                $pdf->down(12);
            }
        }
        $pdf->right('Number: '.$doc['number'], self::RIGHT, 10);
        $pdf->down(12);
        $pdf->right('Date: '.$doc['issuedOn'], self::RIGHT, 10);
        $pdf->down(26);

        $pdf->text('Billed to', self::LEFT, 9, true);
        $pdf->down(13);
        foreach (array_merge([$buyer['name']], '' !== $buyer['address'] ? SimplePdf::wrap($buyer['address'], 300, 10) : [], '' !== $buyer['vatNumber'] ? ['VAT no. '.$buyer['vatNumber']] : []) as $line) {
            $pdf->text($line, self::LEFT, 10);
            $pdf->down(13);
        }
        $pdf->down(14);

        $pdf->text('Description', self::LEFT, 9, true);
        $pdf->right('Qty', self::QTY, 9, true);
        $pdf->right('Unit price', self::UNIT, 9, true);
        $pdf->right('Amount', self::RIGHT, 9, true);
        $pdf->down(5);
        $pdf->rule();
        $pdf->down(14);
        /** @var list<array{description: string, quantity: int, unitMinor: int, lineMinor: int}> $lines */
        $lines = $doc['lines'];
        foreach ($lines as $line) {
            $wrapped = SimplePdf::wrap($line['description'], self::QTY - self::LEFT - 50, 10);
            $pdf->right((string) $line['quantity'], self::QTY, 10);
            $pdf->right(self::money($line['unitMinor']), self::UNIT, 10);
            $pdf->right(self::money($line['lineMinor']), self::RIGHT, 10);
            foreach ($wrapped as $part) {
                $pdf->text($part, self::LEFT, 10);
                $pdf->down(13);
            }
            $pdf->down(3);
        }
        $pdf->rule();
        $pdf->down(16);
        if ((int) $doc['vatMinor'] > 0) {
            $pdf->text('Includes VAT at '.rtrim(rtrim(number_format((int) $doc['vatRateBp'] / 100, 2, '.', ''), '0'), '.').'%', self::LEFT, 10);
            $pdf->right(self::money((int) $doc['vatMinor']), self::RIGHT, 10);
            $pdf->down(16);
        }
        $pdf->text('Total paid', self::LEFT, 12, true);
        $pdf->right(self::money((int) $doc['totalMinor']), self::RIGHT, 12, true);
        $pdf->down(26);

        /** @var list<array{number: string, issuedOn: string, totalMinor: int}> $notes */
        $notes = $doc['creditNotes'];
        if ([] !== $notes) {
            $pdf->text('Credit notes', self::LEFT, 9, true);
            $pdf->down(13);
            foreach ($notes as $note) {
                $pdf->text($note['number'].' · '.$note['issuedOn'], self::LEFT, 10);
                $pdf->right('-'.self::money($note['totalMinor']), self::RIGHT, 10);
                $pdf->down(13);
            }
        }

        return $pdf->render();
    }

    /**
     * A credit note against the invoice in `$doc`: the same issuer and buyer, the lines that were credited and the total.
     *
     * @param array<string, mixed>                                                                                                             $doc
     * @param array{number: string, issuedOn: string, totalMinor: int, vatMinor: int, lines: list<array{description: string, lineMinor: int}>} $note
     */
    public static function renderCreditNote(array $doc, array $note): string
    {
        $pdf = new SimplePdf();
        /** @var array{legalName: string, address: string, registrationNumber: string, npoNumber: string, vatNumber: string} $issuer */
        $issuer = $doc['issuer'];
        /** @var array{name: string, address: string, vatNumber: string} $buyer */
        $buyer = $doc['buyer'];
        $pdf->text('' !== $issuer['legalName'] ? $issuer['legalName'] : 'Credit note', self::LEFT, 16, true);
        $pdf->right('Credit Note', self::RIGHT, 16, true);
        $pdf->down(18);
        foreach (['' !== $issuer['address'] ? $issuer['address'] : null, '' !== $issuer['registrationNumber'] ? 'Registration no. '.$issuer['registrationNumber'] : null, '' !== $issuer['npoNumber'] ? 'NPO no. '.$issuer['npoNumber'] : null, '' !== $issuer['vatNumber'] ? 'VAT no. '.$issuer['vatNumber'] : null] as $line) {
            if (null !== $line) {
                $pdf->text($line, self::LEFT, 9);
                $pdf->down(12);
            }
        }
        $pdf->right('Number: '.$note['number'], self::RIGHT, 10);
        $pdf->down(12);
        $pdf->right('Date: '.$note['issuedOn'], self::RIGHT, 10);
        $pdf->down(12);
        $pdf->right('Against invoice '.$doc['number'], self::RIGHT, 10);
        $pdf->down(26);
        $pdf->text('Credited to', self::LEFT, 9, true);
        $pdf->down(13);
        foreach (array_merge([$buyer['name']], '' !== $buyer['address'] ? SimplePdf::wrap($buyer['address'], 300, 10) : [], '' !== $buyer['vatNumber'] ? ['VAT no. '.$buyer['vatNumber']] : []) as $line) {
            $pdf->text($line, self::LEFT, 10);
            $pdf->down(13);
        }
        $pdf->down(14);
        $pdf->text('Description', self::LEFT, 9, true);
        $pdf->right('Amount', self::RIGHT, 9, true);
        $pdf->down(5);
        $pdf->rule();
        $pdf->down(14);
        foreach ($note['lines'] as $line) {
            $pdf->right(self::money($line['lineMinor']), self::RIGHT, 10);
            foreach (SimplePdf::wrap($line['description'], 380, 10) as $part) {
                $pdf->text($part, self::LEFT, 10);
                $pdf->down(13);
            }
            $pdf->down(3);
        }
        $pdf->rule();
        $pdf->down(16);
        if ($note['vatMinor'] > 0) {
            $pdf->text('Includes VAT', self::LEFT, 10);
            $pdf->right(self::money($note['vatMinor']), self::RIGHT, 10);
            $pdf->down(16);
        }
        $pdf->text('Total credited', self::LEFT, 12, true);
        $pdf->right(self::money($note['totalMinor']), self::RIGHT, 12, true);

        return $pdf->render();
    }

    public static function money(int $minor): string
    {
        return 'R '.number_format($minor / 100, 2, '.', ' ');
    }
}
