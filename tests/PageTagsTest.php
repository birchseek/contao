<?php

declare(strict_types=1);

namespace BirchSeek\Contao\Tests;

use BirchSeek\Contao\Page\PageTags;
use PHPUnit\Framework\TestCase;

final class PageTagsTest extends TestCase
{
    public function testAddsOnlyTheMissingTags(): void
    {
        $tags = new PageTags(['og:title' => 'New', 'og:image' => '', 'og:description' => 'A "b" <c>', 'twitter:card' => 'summary'], '');

        self::assertSame(
            '<head><meta property="og:title" content="Old">'
            . '<meta property="og:description" content="A &quot;b&quot; &lt;c&gt;">' . "\n"
            . '<meta name="twitter:card" content="summary">' . "\n" . '</head><body></body>',
            $tags->addTo('<head><meta property="og:title" content="Old"></head><body></body>')
        );
    }

    public function testStructuredDataCannotCloseItsElement(): void
    {
        self::assertSame(
            '<head><script type="application/ld+json">{"name":"\u003c/script>$1"}</script>' . "\n" . '</head>',
            (new PageTags([], '{"name":"</script>$1"}'))->addTo('<head></head>')
        );
    }

    public function testLeavesAPageWithNoHeadAlone(): void
    {
        self::assertSame('{}', (new PageTags(['og:title' => 'New'], '{}'))->addTo('{}'));
    }
}
