<?php

declare(strict_types=1);

namespace BirchSeek\Contao\Settings;

use BirchSeek\Contao\Webhook\DeliverController;
use BirchSeek\Contao\Webhook\DeliveryLog;
use Contao\CoreBundle\DependencyInjection\Attribute\AsCallback;
use Contao\DataContainer;
use Doctrine\DBAL\Connection;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Twig\Environment;

/**
 * The BirchSeek section in the form of a news archive.
 */
final class ArchiveForm
{
    public function __construct(
        private readonly Connection $connection,
        private readonly SecretBox $secrets,
        private readonly DeliveryLog $log,
        private readonly UrlGeneratorInterface $urls,
        private readonly Environment $twig
    ) {}

    #[AsCallback(table: 'tl_news_archive', target: 'fields.birchseekInfo.input_field')]
    public function showConnection(DataContainer $dc): string
    {
        $endpoint = $this->urls->generate(
            DeliverController::ROUTE,
            ['archive' => $dc->id],
            UrlGeneratorInterface::ABSOLUTE_URL
        );

        return $this->twig->render('@BirchSeekContao/connection.html.twig', [
            // BirchSeek posts over https only.
            'endpoint' => preg_replace('~^http:~', 'https:', $endpoint),
            'delivery' => $this->log->latest((int)$dc->id),
        ]);
    }

    #[AsCallback(table: 'tl_news_archive', target: 'fields.birchseekSecret.load')]
    public function hideSecret(): string
    {
        return '';
    }

    /**
     * @param array<string, mixed> $attributes
     * @return array<string, mixed>
     */
    #[AsCallback(table: 'tl_news_archive', target: 'fields.birchseekSecret.attributes')]
    public function describeSecret(array $attributes, ?DataContainer $dc = null): array
    {
        $isSaved = $dc?->id && $this->savedSecret((int)$dc->id) !== '';

        return [
            'autocomplete' => 'new-password',
            'placeholder' => $isSaved ? $GLOBALS['TL_LANG']['tl_news_archive']['birchseekSecretSaved'] : '',
        ] + $attributes;
    }

    #[AsCallback(table: 'tl_news_archive', target: 'fields.birchseekSecret.save')]
    public function sealSecret(mixed $value, DataContainer $dc): string
    {
        $secret = is_string($value) ? trim($value) : '';

        return $secret === '' ? $this->savedSecret((int)$dc->id) : $this->secrets->seal($secret);
    }

    private function savedSecret(int $archiveId): string
    {
        return (string)$this->connection->fetchOne('SELECT birchseekSecret FROM tl_news_archive WHERE id = ?', [$archiveId]);
    }
}
