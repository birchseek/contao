<?php

declare(strict_types=1);

namespace BirchSeek\Contao\Webhook;

use BirchSeek\Contao\Settings\ArchiveSettingsRepository;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

/**
 * The public address that BirchSeek posts to: https://example.com/birchseek/deliver/<ID of the news archive>
 */
#[Route('/birchseek/deliver/{archive}', name: self::ROUTE, requirements: ['archive' => '\d{1,9}'])]
final class DeliverController
{
    public const ROUTE = 'birchseek_deliver';

    private const MAX_BODY_BYTES = 10 * 1024 * 1024;

    public function __construct(
        private readonly Receiver $receiver,
        private readonly ArchiveSettingsRepository $settings
    ) {}

    public function __invoke(Request $request, int $archive): JsonResponse
    {
        if (!$request->isMethod('POST')) {
            return $this->respond(Answer::error(405, 'Use POST.'), ['Allow' => 'POST']);
        }
        // A longer body is cut, and then its signature is wrong.
        $body = (string)stream_get_contents($request->getContent(true), self::MAX_BODY_BYTES);

        return $this->respond($this->receiver->handle(
            $this->settings->find($archive),
            (string)$request->headers->get('X-BirchSeek-Signature'),
            (string)$request->headers->get('X-BirchSeek-Delivery-Id'),
            $body
        ));
    }

    /**
     * @param array<string, string> $headers
     */
    private function respond(Answer $answer, array $headers = []): JsonResponse
    {
        $response = new JsonResponse(null, $answer->status, $headers + ['Cache-Control' => 'no-store']);
        $response->setEncodingOptions(JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
        $response->setData($answer->body);

        return $response;
    }
}
