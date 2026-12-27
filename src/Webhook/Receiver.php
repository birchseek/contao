<?php

declare(strict_types=1);

namespace BirchSeek\Contao\Webhook;

use BirchSeek\Contao\Article\Article;
use BirchSeek\Contao\Article\ArticleWriter;
use BirchSeek\Contao\Settings\ArchiveSettings;
use BirchSeek\Contao\Settings\SetupError;
use Psr\Log\LoggerInterface;

/**
 * Checks a delivery and gives the answer for it. The rules are at https://birchseek.com/docs/webhook/
 */
final class Receiver
{
    private const NAME = 'contao/1.0.0';

    public function __construct(
        private readonly ArticleWriter $writer,
        private readonly DeliveryLog $log,
        private readonly LoggerInterface $logger
    ) {}

    public function handle(?ArchiveSettings $settings, string $signature, string $deliveryId, string $body): Answer
    {
        if (!$settings || !Signature::isValid($signature, $body, $settings->secret, time())) {
            return Answer::error(401, 'The signature is not valid.');
        }
        $payload = json_decode($body, true);
        if (!is_array($payload)) {
            return Answer::error(400, 'The body is not valid JSON.');
        }

        return match ($payload['event'] ?? null) {
            'ping' => Answer::ok(['receiver' => self::NAME]),
            'article.published' => $this->receiveArticle($settings, $payload, $deliveryId),
            default => Answer::error(400, 'The event is not known.'),
        };
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function receiveArticle(ArchiveSettings $settings, array $payload, string $deliveryId): Answer
    {
        try {
            $article = Article::fromPayload($payload['article'] ?? null);
        } catch (InvalidPayload $e) {
            return Answer::error(400, $e->getMessage());
        }
        if (($payload['test'] ?? false) === true) {
            try {
                $this->writer->check($settings);
            } catch (SetupError $e) {
                return Answer::error(500, $e->getMessage());
            }

            return Answer::ok(['test' => true]);
        }

        try {
            return $this->log->locked($settings->archiveId, fn(): Answer => $this->save($settings, $article, $deliveryId));
        } catch (\Throwable $e) {
            $this->logger->error('BirchSeek could not save an article', ['exception' => $e]);
            $this->log->addFailure($settings->archiveId, $deliveryId, $article->title, $e->getMessage());

            return Answer::error(500, $e instanceof SetupError ? $e->getMessage() : 'Contao could not save the article.');
        }
    }

    private function save(ArchiveSettings $settings, Article $article, string $deliveryId): Answer
    {
        $result = $this->log->findResult($settings->archiveId, $deliveryId);
        if (!$result) {
            $result = $this->writer->write($article, $settings);
            $this->log->addSuccess($settings->archiveId, $deliveryId, $article->title, $result);
        }

        return Answer::ok($result);
    }
}
