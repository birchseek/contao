<?php

declare(strict_types=1);

namespace BirchSeek\Contao\Article;

/**
 * The body of an article starts with its title as an h1. The site prints the title itself.
 */
final class OpeningHeading
{
    public static function removeFromHtml(string $html, string $title): string
    {
        $found = preg_match('~^\s*<h1\b[^>]*>(.*?)</h1>\s*~is', $html, $match);

        return $found && self::isSame(strip_tags($match[1]), $title) ? substr($html, strlen($match[0])) : $html;
    }

    private static function isSame(string $heading, string $title): bool
    {
        return self::normalize($heading) === self::normalize($title);
    }

    private static function normalize(string $text): string
    {
        return mb_strtolower(trim(html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8')));
    }
}
