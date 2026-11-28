<?php

declare(strict_types=1);

namespace App\Events\Application\Contract;

use App\Communications\Application\Contract\DeliverySnapshot;

/**
 * Implemented by modules that queue their own emails from the system rather than from a signed-in member of staff (for
 * example ticket emails after a verified payment). Events relays Communications' eligibility questions for those templates;
 * the module judges its frozen evidence before every send.
 */
interface SystemDeliveryEvidence
{
    /** @return list<string> the template keys this evidence judges */
    public function templates(): array;

    public function stillValid(DeliverySnapshot $delivery): bool;
}
