<?php

declare(strict_types=1);

namespace BirchSeek\Contao\Settings;

use Doctrine\DBAL\Connection;

final class ArchiveSettingsRepository
{
    public function __construct(private readonly Connection $connection, private readonly SecretBox $secrets) {}

    /**
     * Null when the archive does not exist or does not receive articles.
     */
    public function find(int $archiveId): ?ArchiveSettings
    {
        $row = $this->connection->fetchAssociative(
            'SELECT birchseekSecret, birchseekAuthor, birchseekPublish FROM tl_news_archive WHERE id = ? AND birchseek = ?',
            [$archiveId, 1]
        );

        return $row ? new ArchiveSettings(
            $archiveId,
            $this->secrets->open($row['birchseekSecret']),
            (int)$row['birchseekAuthor'],
            (bool)$row['birchseekPublish']
        ) : null;
    }
}
