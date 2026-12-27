<?php

declare(strict_types=1);

namespace BirchSeek\Contao\Media;

use Contao\Automator;
use Contao\File;
use Contao\FilesModel;
use Contao\Folder;
use Psr\Log\LoggerInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\Service\ResetInterface;

/**
 * Copies images from BirchSeek into the folder "birchseek" of the file manager.
 */
final class ImageLibrary implements ResetInterface
{
    private const FOLDER = 'birchseek';

    private const HOST = 'api.birchseek.com';

    private const EXTENSIONS = [
        'image/webp' => 'webp',
        'image/png' => 'png',
        'image/jpeg' => 'jpg',
        'image/gif' => 'gif',
        'image/avif' => 'avif',
    ];

    private const MAX_BYTES = 10 * 1024 * 1024;

    private const TIMEOUT_SECONDS = 10;

    // BirchSeek waits 30 seconds for the answer.
    private const TOTAL_SECONDS = 20;

    private ?float $deadline = null;

    public function __construct(
        private readonly HttpClientInterface $http,
        private readonly LoggerInterface $logger,
        private readonly string $projectDir,
        private readonly string $uploadPath
    ) {}

    /**
     * @param string $sha256 The hash of the file when it is known, or an empty string
     * @return string|null The UUID of the file, or null when the URL is not a BirchSeek image or the copy failed
     */
    public function copy(string $url, string $sha256, string $alt): ?string
    {
        if (!self::isAllowed($url)) {
            return null;
        }
        $this->deadline ??= microtime(true) + self::TOTAL_SECONDS;
        try {
            return ($this->find($sha256) ?? $this->store($this->download($url), $alt))->uuid;
        } catch (\Throwable $e) {
            $this->logger->warning('BirchSeek could not copy the image {url}', ['url' => $url, 'exception' => $e]);

            return null;
        }
    }

    public static function isAllowed(string $url): bool
    {
        $parts = parse_url($url);

        return is_array($parts)
            && ($parts['scheme'] ?? '') === 'https'
            && ($parts['host'] ?? '') === self::HOST
            && !isset($parts['port'])
            && !isset($parts['user']);
    }

    public function reset(): void
    {
        $this->deadline = null;
    }

    private function find(string $sha256): ?FilesModel
    {
        foreach ($sha256 === '' ? [] : self::EXTENSIONS as $extension) {
            $path = $this->path($sha256, $extension);
            if (is_file($this->projectDir . '/' . $path) && $file = (new File($path))->getModel()) {
                return $file;
            }
        }

        return null;
    }

    private function download(string $url): string
    {
        if (microtime(true) > $this->deadline) {
            throw new \RuntimeException('There is no time left for this delivery.');
        }
        $response = $this->http->request('GET', $url, [
            'max_redirects' => 0,
            'max_duration' => self::TIMEOUT_SECONDS,
            'headers' => ['Accept' => implode(', ', array_keys(self::EXTENSIONS))],
            'on_progress' => static function (int $received): void {
                if ($received > self::MAX_BYTES) {
                    throw new \RuntimeException('The file is larger than 10 MB.');
                }
            },
        ]);
        if ($response->getStatusCode() !== 200) {
            throw new \RuntimeException('HTTP status ' . $response->getStatusCode());
        }

        return $response->getContent();
    }

    private function store(string $bytes, string $alt): FilesModel
    {
        $type = getimagesizefromstring($bytes)['mime'] ?? '';
        $extension = self::EXTENSIONS[$type] ?? throw new \RuntimeException('The file is not an allowed image type.');
        $sha256 = hash('sha256', $bytes);
        if ($model = $this->find($sha256)) {
            return $model;
        }
        $this->makePublicFolder();
        $file = new File($this->path($sha256, $extension));
        $file->write($bytes);
        $file->close();

        $model = $file->getModel() ?? throw new \RuntimeException('Contao did not index the file.');
        $model->meta = serialize([$GLOBALS['TL_LANGUAGE'] ?? 'en' => ['alt' => $alt]]);

        return $model->save();
    }

    private function makePublicFolder(): void
    {
        $folder = new Folder($this->uploadPath . '/' . self::FOLDER);
        if (!$folder->isUnprotected()) {
            $folder->unprotect();
            (new Automator())->generateSymlinks();
        }
    }

    private function path(string $sha256, string $extension): string
    {
        return $this->uploadPath . '/' . self::FOLDER . "/$sha256.$extension";
    }
}
