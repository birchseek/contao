<?php

declare(strict_types=1);

namespace BirchSeek\Contao\Article;

/**
 * Cuts the article into text, images and videos. Contao has a content element for each of these.
 */
final class ArticleBody
{
    private const VIDEO = '~^https://www\.youtube-nocookie\.com/embed/([\w-]+)$~';

    /**
     * @return list<TextBlock|ImageBlock|VideoBlock>
     */
    public static function blocks(string $html): array
    {
        $document = new \DOMDocument();
        $document->loadHTML(
            '<!DOCTYPE html><html><head><meta charset="utf-8"></head><body>' . $html . '</body></html>',
            LIBXML_NOERROR | LIBXML_NOWARNING
        );
        $body = $document->getElementsByTagName('body')->item(0);
        $blocks = [];
        $text = '';
        foreach ($body ? iterator_to_array($body->childNodes, false) : [] as $node) {
            $media = self::takeMedia($node);
            if (!$media && !self::isEmpty($node) || trim($node->textContent) !== '') {
                $text .= $document->saveHTML($node);
            }
            if ($media) {
                $blocks = [...$blocks, ...self::textBlock($text), ...$media];
                $text = '';
            }
        }

        return [...$blocks, ...self::textBlock($text)];
    }

    /**
     * Takes the images and videos out of a node.
     *
     * @return list<ImageBlock|VideoBlock>
     */
    private static function takeMedia(\DOMNode $node): array
    {
        if (!$node instanceof \DOMElement) {
            return [];
        }
        $blocks = [];
        $isMedia = in_array($node->tagName, ['img', 'iframe'], true);
        $elements = $isMedia ? [$node] : [...$node->getElementsByTagName('img'), ...$node->getElementsByTagName('iframe')];
        foreach ($elements as $element) {
            $url = $element->getAttribute('src');
            if ($element->tagName === 'img' && preg_match('~^https?://~', $url)) {
                $blocks[] = new ImageBlock($url, $element->getAttribute('alt'));
            } elseif (preg_match(self::VIDEO, $url, $match)) {
                $blocks[] = new VideoBlock($match[1], $element->getAttribute('title'));
            }
            if (!$isMedia) {
                $element->parentNode?->removeChild($element);
            }
        }

        return $blocks;
    }

    /**
     * A paragraph, an image or a frame with nothing that this class keeps.
     */
    private static function isEmpty(\DOMNode $node): bool
    {
        return in_array($node->nodeName, ['p', 'img', 'iframe'], true) && trim($node->textContent) === '';
    }

    /**
     * @return list<TextBlock>
     */
    private static function textBlock(string $html): array
    {
        $html = trim($html);

        return $html === '' ? [] : [new TextBlock($html)];
    }
}
