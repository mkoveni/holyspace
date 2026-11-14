<?php

declare(strict_types=1);

namespace App\Communications\Application\Command\UpdateEmailBranding;

use App\Communications\Application\Contract\CommunicationAudit;
use App\Communications\Application\Contract\EmailBrandings;
use App\Communications\Domain\CommunicationException;
use App\IdentityAccess\Application\Contract\PermissionChecker;
use App\Shared\Application\CommandHandler;
use Psr\Clock\ClockInterface;

/** Changes the header and footer of future emails; messages already sent are untouched. */
final readonly class UpdateEmailBrandingHandler implements CommandHandler
{
    public function __construct(
        private PermissionChecker $authorization,
        private EmailBrandings $brandings,
        private CommunicationAudit $audit,
        private ClockInterface $clock,
    ) {
    }

    public function handle(UpdateEmailBrandingCommand $command): int
    {
        $this->authorization->requireActorPermission($command->actorId, 'communications.templates.manage');
        $now = $this->clock->now();
        if (!$this->brandings->replace($command->branding, $command->expectedVersion, $command->actorId, $now)) {
            throw CommunicationException::conflict('This record changed. Refresh before saving.');
        }
        $this->audit->record($command->actorId, 'branding.updatebranding', '00000000-0000-0000-0000-000000000001', '', $now);

        return $command->expectedVersion + 1;
    }
}
