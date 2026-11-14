<?php

declare(strict_types=1);

namespace App\Communications\Application\Contract;

/** Insert-only files of a delivery, kept apart from the delivery aggregate. */
interface DeliveryAttachmentStore
{
    /** @param list<DeliveryAttachment> $attachments */
    public function store(string $deliveryId, array $attachments): void;

    /** @return list<DeliveryAttachment> in the order they were queued */
    public function of(string $deliveryId): array;
}
