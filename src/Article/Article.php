<?php

declare(strict_types=1);

namespace BirchSeek\Contao\Article;

use BirchSeek\Contao\Webhook\InvalidPayload;

/**
 * The part of the article.published payload that the bundle uses.
 */
final class Article
{
    /**
     * @param array<string, string> $imageHashes SHA-256 by image URL
     */
    private function __construct(
        public readonly string $id,
        public readonly string $title,
        public readonly string $slug,
        public readonly string $html,
        public readonly string $excerpt,
        public readonly string $seoTitle,
        public readonly string $description,
        public readonly int $publishedAt,
        public readonly string $imageUrl,
        public readonly string $imageAlt,
        public readonly array $imageHashes,
        public readonly string $jsonLd
    ) {}

    public static function fromPayload(mixed $data): self
    {
        if (!is_array($data)) {
            throw new InvalidPayload('The article is missing.');
        }
        $id = strtolower(self::text($data, 'id'));
        if (!preg_match('/^[0-9a-f]{8}(-[0-9a-f]{4}){3}-[0-9a-f]{12}$/', $id)) {
            throw new InvalidPayload('article.id is not a UUID.');
        }
        foreach (['title', 'slug', 'html'] as $field) {
            if (self::text($data, $field) === '') {
                throw new InvalidPayload("article.$field is missing.");
            }
        }
        $meta = self::list($data, 'meta');
        $featured = self::list($data, 'featured_image');
        $schema = self::list($data, 'schema');

        return new self(
            $id,
            self::text($data, 'title'),
            self::text($data, 'slug'),
            OpeningHeading::removeFromHtml(self::text($data, 'html'), self::text($data, 'title')),
            self::text($data, 'excerpt'),
            self::text($meta, 'title'),
            self::text($meta, 'description'),
            min(strtotime(self::text($data, 'published_at')) ?: time(), time()),
            self::text($featured, 'url'),
            self::text($featured, 'alt'),
            self::hashes([$featured, ...self::list($data, 'images')]),
            $schema ? json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) : ''
        );
    }

    /**
     * @param mixed[] $data
     */
    private static function text(array $data, string $key): string
    {
        return is_string($data[$key] ?? null) ? trim($data[$key]) : '';
    }

    /**
     * @param mixed[] $data
     * @return mixed[]
     */
    private static function list(array $data, string $key): array
    {
        return is_array($data[$key] ?? null) ? $data[$key] : [];
    }

    /**
     * @param mixed[] $images
     * @return array<string, string>
     */
    private static function hashes(array $images): array
    {
        $hashes = [];
        foreach (array_filter($images, is_array(...)) as $image) {
            if (preg_match('/^[0-9a-f]{64}$/', self::text($image, 'sha256'))) {
                $hashes[self::text($image, 'url')] = $image['sha256'];
            }
        }
        return $hashes;
    }
}
