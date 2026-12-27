<?php

declare(strict_types=1);

namespace BirchSeek\Contao\Settings;

/**
 * Seals the signing secret with the key of the installation, so that the database, the versions and an export
 * do not show it.
 */
final class SecretBox
{
    private readonly string $key;

    public function __construct(#[\SensitiveParameter] string $kernelSecret)
    {
        $this->key = hash_hmac('sha256', 'birchseek signing secret', $kernelSecret, true);
    }

    public function seal(#[\SensitiveParameter] string $secret): string
    {
        $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);

        return base64_encode($nonce . sodium_crypto_secretbox($secret, $nonce, $this->key));
    }

    /**
     * An empty string when nothing is saved or the key of the installation changed.
     */
    public function open(string $sealed): string
    {
        $bytes = base64_decode($sealed, true);
        if ($bytes === false || strlen($bytes) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES) {
            return '';
        }

        return sodium_crypto_secretbox_open(
            substr($bytes, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES),
            substr($bytes, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES),
            $this->key
        ) ?: '';
    }
}
