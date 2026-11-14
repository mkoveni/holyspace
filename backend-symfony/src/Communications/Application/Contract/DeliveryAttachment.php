<?php

declare(strict_types=1);

namespace App\Communications\Application\Contract;

use App\Communications\Domain\CommunicationException;

/**
 * A file that travels with an approved email. Deliberately narrow: only PDFs, small, with a plain file name, so an
 * attachment can never smuggle a path, a script or a large payload into the queue.
 */
final readonly class DeliveryAttachment
{
    public const int MAX_BYTES = 2097152;
    public const int MAX_PER_DELIVERY = 3;
    public const string PDF = 'application/pdf';

    public string $sha256;

    public function __construct(public string $filename, public string $contentType, public string $content)
    {
        if (1 !== preg_match('/^[A-Za-z0-9._-]{1,80}$/', $filename) || str_contains($filename, '..')) {
            throw CommunicationException::invalid('An attachment needs a plain file name.');
        }
        if (self::PDF !== $contentType || !str_starts_with($content, '%PDF-')) {
            throw CommunicationException::invalid('Only PDF files can be attached.');
        }
        if (\strlen($content) > self::MAX_BYTES) {
            throw CommunicationException::invalid('An attachment must be between 1 byte and 2 MB.');
        }
        $this->sha256 = hash('sha256', $content);
    }

    public function __debugInfo(): array
    {
        return ['filename' => $this->filename, 'bytes' => \strlen($this->content)];
    }
}
