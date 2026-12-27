<?php

declare(strict_types=1);

namespace BirchSeek\Contao\Webhook;

final class Delivery
{
    /**
     * @param array<string, mixed> $result
     */
    public function __construct(
        public readonly \DateTimeImmutable $received,
        public readonly string $title,
        public readonly bool $accepted,
        public readonly array $result
    ) {}
}
