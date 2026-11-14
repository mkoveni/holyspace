<?php

declare(strict_types=1);

namespace App\Communications\Presentation;

use App\Communications\Application\Command\UpdateEmailBranding\UpdateEmailBrandingCommand;
use App\Communications\Application\Contract\EmailBrandings;
use App\Communications\Application\EmailFrame;
use App\Communications\Domain\EmailBranding;
use App\Communications\Presentation\Request\EmailBrandingRequest;
use App\IdentityAccess\Application\Contract\AuthenticatedAccount;
use App\Shared\Application\CommandBus;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/** The header and footer around every HTML email: read and preview with communications.templates.read, change with communications.templates.manage. */
#[Route('/api/communications/branding')]
final readonly class BrandingController
{
    private const string SAMPLE = '<h2>Hello Grace</h2><p>This is how your messages will look. Your logo, name and tagline sit in the header, and your footer closes every email.</p><ul><li>Clear headings and comfortable reading</li><li>Links that <a href="https://example.org">stand out</a></li></ul><blockquote>A little preparation. A more personal message.</blockquote>';

    public function __construct(
        private AuthenticatedAccount $account,
        private CommandBus $commands,
        private EmailBrandings $brandings,
        private EmailFrame $frame,
    ) {
    }

    #[IsGranted('communications.templates.read')]
    #[Route('', methods: ['GET'])]
    public function get(): JsonResponse
    {
        return new JsonResponse(self::view($this->brandings->current()));
    }

    #[IsGranted('communications.templates.manage')]
    #[Route('', methods: ['PUT'])]
    public function update(#[MapRequestPayload] EmailBrandingRequest $request): JsonResponse
    {
        $version = $this->commands->dispatch(new UpdateEmailBrandingCommand($this->account->requireAccount(), $request->expectedVersion, self::branding($request)));

        return new JsonResponse(['version' => $version]);
    }

    /** Frames a sample message with unsaved branding, so editors see the header before saving. */
    #[IsGranted('communications.templates.read')]
    #[Route('/preview', methods: ['POST'])]
    public function preview(#[MapRequestPayload] EmailBrandingRequest $request): JsonResponse
    {
        return new JsonResponse(['html' => $this->frame->render(self::branding($request), 'Preview', self::SAMPLE)]);
    }

    private static function branding(EmailBrandingRequest $r): EmailBranding
    {
        return new EmailBranding($r->appName, $r->logoUrl, $r->tagline, $r->accentColor, $r->headerStyle, $r->footerText, $r->expectedVersion);
    }

    /** @return array<string, mixed> */
    private static function view(EmailBranding $b): array
    {
        return ['appName' => $b->appName, 'logoUrl' => $b->logoUrl, 'tagline' => $b->tagline, 'accentColor' => $b->accentColor, 'headerStyle' => $b->headerStyle, 'footerText' => $b->footerText, 'version' => $b->version];
    }
}
