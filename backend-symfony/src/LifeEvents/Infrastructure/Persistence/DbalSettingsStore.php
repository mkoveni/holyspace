<?php

declare(strict_types=1);

namespace App\LifeEvents\Infrastructure\Persistence;

use App\LifeEvents\Application\Contract\SettingsReader;
use App\LifeEvents\Domain\DigestSchedule;
use App\LifeEvents\Domain\LifeEventException;
use App\LifeEvents\Domain\LifeEventSettings;
use App\LifeEvents\Domain\Repository\SettingsRepository;
use App\Shared\Domain\Revision;
use App\Shared\Infrastructure\Persistence\Timestamps;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\ParameterType;

/** Reads and writes the single settings row. Kept in one class because both sides are the same tiny table. */
final readonly class DbalSettingsStore implements SettingsRepository, SettingsReader
{
    public function __construct(private Connection $connection)
    {
    }

    public function findForUpdate(): LifeEventSettings
    {
        $row = $this->connection->fetchAssociative('SELECT * FROM life_event_settings WHERE id = 1 FOR UPDATE');
        if (false === $row) {
            throw LifeEventException::missing('Life event settings');
        }

        return LifeEventSettings::reconstitute(
            (int) $row['week_start'],
            $this->schedule($row),
            null === $row['updated_by'] ? null : (string) $row['updated_by'],
            Revision::reconstitute((int) $row['version'], Timestamps::fromDatabase((string) $row['created_at']), Timestamps::fromDatabase((string) $row['updated_at'])),
        );
    }

    public function save(LifeEventSettings $settings): void
    {
        $changed = $this->connection->executeStatement(
            'UPDATE life_event_settings SET week_start = :week, digest_enabled = :enabled, digest_send_time = :time, digest_time_zone = :zone, digest_send_empty = :empty, updated_by = :by, updated_at = :updated, version = :version WHERE id = 1 AND version = :previous',
            [
                'week' => $settings->weekStart,
                'enabled' => $settings->digest->enabled,
                'time' => $settings->digest->sendTime,
                'zone' => $settings->digest->timeZone,
                'empty' => $settings->digest->sendEmpty,
                'by' => $settings->updatedBy,
                'updated' => Timestamps::toDatabase($settings->revision->timeline->updatedAt),
                'version' => $settings->revision->version,
                'previous' => $settings->revision->previousVersion(),
            ],
            ['enabled' => ParameterType::BOOLEAN, 'empty' => ParameterType::BOOLEAN],
        );
        if (1 !== $changed) {
            throw LifeEventException::conflict('The settings changed. Refresh before trying again.');
        }
    }

    public function digest(): DigestSchedule
    {
        $row = $this->connection->fetchAssociative('SELECT * FROM life_event_settings WHERE id = 1');

        return false === $row ? DigestSchedule::off() : $this->schedule($row);
    }

    public function weekStart(): int
    {
        return (int) $this->connection->fetchOne('SELECT week_start FROM life_event_settings WHERE id = 1');
    }

    public function version(): int
    {
        return (int) $this->connection->fetchOne('SELECT version FROM life_event_settings WHERE id = 1');
    }

    /** @param array<string, mixed> $row */
    private function schedule(array $row): DigestSchedule
    {
        return DigestSchedule::of(
            (bool) $row['digest_enabled'],
            substr((string) $row['digest_send_time'], 0, 5),
            null === $row['digest_time_zone'] ? null : (string) $row['digest_time_zone'],
            (bool) $row['digest_send_empty'],
        );
    }
}
