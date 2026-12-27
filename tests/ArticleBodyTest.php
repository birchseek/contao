<?php

declare(strict_types=1);

namespace BirchSeek\Contao\Tests;

use BirchSeek\Contao\Article\ArticleBody;
use BirchSeek\Contao\Article\ImageBlock;
use BirchSeek\Contao\Article\TextBlock;
use BirchSeek\Contao\Article\VideoBlock;
use PHPUnit\Framework\TestCase;

final class ArticleBodyTest extends TestCase
{
    public function testCutsAtImagesAndVideos(): void
    {
        self::assertEquals(
            [
                new TextBlock('<p>One</p><h2>Two</h2>'),
                new ImageBlock('https://api.birchseek.com/m/a.webp', 'A "b"'),
                new TextBlock('<p>Three</p>'),
                new VideoBlock('dQw4w9WgXcQ', 'A & B'),
                new TextBlock('<p>Four</p>'),
            ],
            ArticleBody::blocks(
                '<p>One</p><h2>Two</h2><p><img src="https://api.birchseek.com/m/a.webp" alt="A &quot;b&quot;" /></p><p>Three</p>'
                . '<iframe src="https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ" title="A &amp; B"></iframe><p>Four</p>'
            )
        );
    }

    public function testTakesAnImageOutOfAParagraphWithText(): void
    {
        self::assertEquals(
            [new TextBlock('<p>Before  after</p>'), new ImageBlock('https://example.com/a.png', '')],
            ArticleBody::blocks('<p>Before <img src="https://example.com/a.png" alt=""> after</p>')
        );
    }

    public function testDropsOtherFramesAndImages(): void
    {
        self::assertEquals(
            [new TextBlock('<p>Text</p>')],
            ArticleBody::blocks(
                '<iframe src="https://example.com/embed/y"></iframe><p><iframe src="https://example.com/embed/x"></iframe></p><p>Text</p><p><img src="data:image/svg+xml,x"></p>'
                . '<p><iframe src="https://www.youtube-nocookie.com.example.com/embed/x"></iframe></p>'
            )
        );
    }

    public function testKeepsTablesCodeAndOtherLanguages(): void
    {
        $html = '<table><thead><tr><th>Ä</th></tr></thead><tbody><tr><td>日本</td></tr></tbody></table><pre><code>&lt;b&gt; &amp;&amp;</code></pre>';

        self::assertEquals([new TextBlock($html)], ArticleBody::blocks($html));
    }
}
