<?php

declare(strict_types=1);

namespace BirchSeek\Contao\Article;

final class VideoBlock
{
    public function __construct(public readonly string $youTubeId, public readonly string $title) {}
}
