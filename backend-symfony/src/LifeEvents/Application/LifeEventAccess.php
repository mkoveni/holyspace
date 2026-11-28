<?php

declare(strict_types=1);

namespace App\LifeEvents\Application;

use App\IdentityAccess\Application\Contract\PermissionChecker;

/** Life event permissions: managing implies reading; private notes and settings are their own grants. */
final readonly class LifeEventAccess
{
    public function __construct(private PermissionChecker $permissions)
    {
    }

    public function read(): void
    {
        if (!$this->permissions->hasPermission('life_events.manage')) {
            $this->permissions->requirePermission('life_events.read');
        }
    }

    public function manage(string $actorId): void
    {
        $this->permissions->requireActorPermission($actorId, 'life_events.manage');
    }

    public function canReadNotes(): bool
    {
        return $this->permissions->hasPermission('life_events.notes.read');
    }

    /** Setting private notes or restricting who sees an event is part of reading private notes. */
    public function requireNotes(): void
    {
        $this->permissions->requirePermission('life_events.notes.read');
    }

    /** The signed-in caller may see the daily email's delivery log. */
    public function requireSettings(): void
    {
        $this->permissions->requirePermission('life_events.settings.manage');
    }

    public function manageSettings(string $actorId): void
    {
        $this->permissions->requireActorPermission($actorId, 'life_events.settings.manage');
    }
}
