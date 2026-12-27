<?php

declare(strict_types=1);

namespace BirchSeek\Contao\Article;

use BirchSeek\Contao\Media\ImageLibrary;
use Contao\ContentModel;

/**
 * The content elements of a news. Those that BirchSeek made have a mark, so that an update keeps the ones that a
 * person added.
 */
final class ContentElements
{
    private const SORTING_STEP = 128;

    public function __construct(private readonly ImageLibrary $images, private readonly FieldEncoder $encoder) {}

    /**
     * @param array<string, string> $imageHashes
     * @return array<string, mixed>
     */
    public function fields(TextBlock|ImageBlock|VideoBlock $block, array $imageHashes): array
    {
        return match (true) {
            $block instanceof TextBlock => $this->text($block->html),
            $block instanceof ImageBlock => $this->image($block, $imageHashes[$block->url] ?? ''),
            $block instanceof VideoBlock => $this->video($block),
        };
    }

    /**
     * Puts the new elements in the place of the old ones.
     *
     * @param list<array<string, mixed>> $elements
     */
    public function replace(int $newsId, array $elements): void
    {
        $before = [];
        $after = [];
        $foundOld = false;
        foreach (ContentModel::findBy(['pid=?', 'ptable=?'], [$newsId, 'tl_news'], ['order' => 'sorting']) ?? [] as $element) {
            if ($element->birchseek) {
                $foundOld = true;
                $element->delete();
            } elseif ($foundOld) {
                $after[] = $element;
            } else {
                $before[] = $element;
            }
        }
        $new = array_map(static fn(array $fields): ContentModel => self::newElement($newsId, $fields), $elements);
        foreach ([...$before, ...$new, ...$after] as $position => $element) {
            $element->sorting = ($position + 1) * self::SORTING_STEP;
            $element->save();
        }
    }

    /**
     * @param array<string, mixed> $fields
     */
    private static function newElement(int $newsId, array $fields): ContentModel
    {
        $element = new ContentModel();
        $fields += ['pid' => $newsId, 'ptable' => 'tl_news', 'tstamp' => time(), 'birchseek' => true];
        foreach ($fields as $name => $value) {
            $element->$name = $value;
        }

        return $element;
    }

    /**
     * @return array<string, mixed>
     */
    private function text(string $html): array
    {
        return ['type' => 'text', 'text' => $this->encoder->html($html)];
    }

    /**
     * @return array<string, mixed>
     */
    private function image(ImageBlock $image, string $sha256): array
    {
        $file = $this->images->copy($image->url, $sha256, $image->alt);

        return $file === null
            ? $this->text('<p><img src="' . htmlspecialchars($image->url) . '" alt="' . htmlspecialchars($image->alt) . '"></p>')
            : [
                'type' => 'image',
                'singleSRC' => $file,
                'overwriteMeta' => true,
                'alt' => $this->encoder->text('tl_content', 'alt', $image->alt),
            ];
    }

    /**
     * @return array<string, mixed>
     */
    private function video(VideoBlock $video): array
    {
        $fields = [
            'type' => 'youtube',
            'youtube' => $video->youTubeId,
            'youtubeOptions' => serialize(['youtube_nocookie']),
            'playerAspect' => '16:9',
        ];
        // Older versions of Contao have no title for a video.
        if (isset($GLOBALS['TL_DCA']['tl_content']['fields']['playerTitle'])) {
            $fields['playerTitle'] = $this->encoder->text('tl_content', 'playerTitle', $video->title);
        }

        return $fields;
    }
}
