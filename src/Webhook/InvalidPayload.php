<?php

declare(strict_types=1);

namespace BirchSeek\Contao\Webhook;

/**
 * The body is signed but is not an article. The message is safe to send back.
 */
final class InvalidPayload extends \DomainException {}
