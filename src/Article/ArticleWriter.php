<?php

declare(strict_types=1);

namespace BirchSeek\Contao\Article;

use BirchSeek\Contao\Media\ImageLibrary;
use BirchSeek\Contao\Page\PageCache;
use BirchSeek\Contao\Settings\ArchiveSettings;
use BirchSeek\Contao\Settings\SetupError;
use Contao\Controller;
use Contao\CoreBundle\Framework\ContaoFramework;
use Contao\CoreBundle\Routing\ContentUrlGenerator;
use Contao\CoreBundle\Slug\Slug;
use Contao\NewsArchiveModel;
use Contao\NewsModel;
use Contao\PageModel;
use Contao\UserModel;
use Contao\Versions;
use Doctrine\DBAL\Connection;
use Symfony\Component\Routing\Exception\ExceptionInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * Creates and updates the news of an article.
 */
final class ArticleWriter
{
    public function __construct(
        private readonly ContaoFramework $framework,
        private readonly Connection $connection,
        private readonly ContentUrlGenerator $urls,
        private readonly Slug $slugs,
        private readonly ImageLibrary $images,
        private readonly ContentElements $elements,
        private readonly FieldEncoder $encoder,
        private readonly PageCache $pageCache
    ) {}

    /**
     * @throws SetupError
     */
    public function check(ArchiveSettings $settings): void
    {
        $this->framework->initialize();
        if (!UserModel::findById($settings->authorId)) {
            throw new SetupError('Select an author in the BirchSeek section of the news archive.');
        }
        if (!PageModel::findById(NewsArchiveModel::findById($settings->archiveId)?->jumpTo)) {
            throw new SetupError('Select a redirect page in the news archive.');
        }
    }

    /**
     * @return array{id: string, status: string, url?: string}
     */
    public function write(Article $article, ArchiveSettings $settings): array
    {
        $this->check($settings);
        Controller::loadDataContainer('tl_news');
        Controller::loadDataContainer('tl_content');

        $news = NewsModel::findOneBy('birchseekId', $article->id) ?? $this->newNews($article, $settings);
        $image = $this->images->copy($article->imageUrl, $article->imageHashes[$article->imageUrl] ?? '', $article->imageAlt);
        $blocks = array_map(
            fn(TextBlock|ImageBlock|VideoBlock $block) => $this->elements->fields($block, $article->imageHashes),
            ArticleBody::blocks($article->html)
        );

        $this->connection->transactional(function () use ($news, $article, $image, $blocks): void {
            $this->fill($news, $article, $image);
            if ($news->id) {
                (new Versions('tl_news', $news->id))->initialize();
            }
            $news->save();
            $this->elements->replace((int)$news->id, $blocks);
            (new Versions('tl_news', $news->id))->create(true);
        });
        $this->pageCache->clear($news);

        return [
            'id' => (string)$news->id,
            'status' => $news->published ? 'published' : 'draft',
        ] + array_filter(['url' => $this->url($news)]);
    }

    private function newNews(Article $article, ArchiveSettings $settings): NewsModel
    {
        $news = new NewsModel();
        $news->pid = $settings->archiveId;
        $news->birchseekId = $article->id;
        $news->alias = $this->slugs->generate(
            $article->slug,
            (int)NewsArchiveModel::findById($settings->archiveId)?->jumpTo,
            static fn(string $alias): bool => NewsModel::countBy('alias', $alias) > 0
        );
        $news->author = $settings->authorId;
        $news->date = $article->publishedAt;
        $news->time = $article->publishedAt;
        $news->source = 'default';
        $news->published = $settings->publish;

        return $news;
    }

    /**
     * What each delivery replaces.
     */
    private function fill(NewsModel $news, Article $article, ?string $image): void
    {
        $news->tstamp = time();
        $news->headline = $this->encoder->text('tl_news', 'headline', $article->title);
        $news->pageTitle = $this->encoder->text('tl_news', 'pageTitle', $article->seoTitle);
        $news->description = $this->encoder->text('tl_news', 'description', $article->description);
        $news->teaser = $article->excerpt === '' ? '' : $this->encoder->html('<p>' . htmlspecialchars($article->excerpt) . '</p>');
        $news->birchseekSchema = $article->jsonLd;
        if ($image !== null) {
            $news->addImage = true;
            $news->singleSRC = $image;
            $news->overwriteMeta = true;
            $news->alt = $this->encoder->text('tl_news', 'alt', $article->imageAlt);
        }
    }

    private function url(NewsModel $news): string
    {
        try {
            return $this->urls->generate($news, [], UrlGeneratorInterface::ABSOLUTE_URL);
        } catch (ExceptionInterface) {
            return '';
        }
    }
}
