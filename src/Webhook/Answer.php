<?php

declare(strict_types=1);

namespace BirchSeek\Contao\Webhook;

final class Answer
{
    /**
     * @param array<string, mixed> $body
     */
    private function __construct(public readonly int $status, public readonly array $body) {}

    /**
     * @param array<string, mixed> $body
     */
    public static function ok(array $body): self
    {
        return new self(200, ['ok' => true] + $body);
    }

    public static function error(int $status, string $message): self
    {
        return new self($status, ['ok' => false, 'error' => $message]);
    }
}
