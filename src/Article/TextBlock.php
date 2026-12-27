<?php

declare(strict_types=1);

namespace BirchSeek\Contao\Article;

final class TextBlock
{
    public function __construct(public readonly string $html) {}
}
