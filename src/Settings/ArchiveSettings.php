<?php

declare(strict_types=1);

namespace BirchSeek\Contao\Settings;

/**
 * What the admin saved in the BirchSeek section of a news archive.
 */
final class ArchiveSettings
{
    public function __construct(
        public readonly int $archiveId,
        #[\SensitiveParameter]
        public readonly string $secret,
        public readonly int $authorId,
        public readonly bool $publish
    ) {}
}
