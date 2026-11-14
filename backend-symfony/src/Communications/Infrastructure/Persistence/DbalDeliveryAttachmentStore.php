<?php

declare(strict_types=1);

namespace App\Communications\Infrastructure\Persistence;

use App\Communications\Application\Contract\DeliveryAttachment;
use App\Communications\Application\Contract\DeliveryAttachmentStore;
use App\Shared\Application\IdGenerator;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\ParameterType;

final readonly class DbalDeliveryAttachmentStore implements DeliveryAttachmentStore
{
    public function __construct(private Connection $connection, private IdGenerator $ids)
    {
    }

    public function store(string $deliveryId, array $attachments): void
    {
        foreach ($attachments as $position => $a) {
            $this->connection->executeStatement(
                'INSERT INTO communication_delivery_attachments (id, delivery_id, position, filename, content_type, content, size_bytes, sha256) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                [$this->ids->uuid(), $deliveryId, $position, $a->filename, $a->contentType, $a->content, \strlen($a->content), $a->sha256],
                [5 => ParameterType::LARGE_OBJECT],
            );
        }
    }

    public function of(string $deliveryId): array
    {
        $out = [];
        foreach ($this->connection->fetchAllAssociative('SELECT filename, content_type, content FROM communication_delivery_attachments WHERE delivery_id = ? ORDER BY position', [$deliveryId]) as $r) {
            $content = \is_resource($r['content']) ? (string) stream_get_contents($r['content']) : (string) $r['content'];
            $out[] = new DeliveryAttachment((string) $r['filename'], (string) $r['content_type'], $content);
        }

        return $out;
    }
}
