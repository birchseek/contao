<?php

declare(strict_types=1);

namespace BirchSeek\Contao\Article;

final class ImageBlock
{
    public function __construct(public readonly string $url, public readonly string $alt) {}
}
