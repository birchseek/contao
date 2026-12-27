<?php

declare(strict_types=1);

namespace BirchSeek\Contao\Page;

use Contao\NewsArchiveModel;
use Contao\NewsModel;
use Contao\PageModel;
use FOS\HttpCacheBundle\CacheManager;

final class PageCache
{
    public function __construct(private readonly ?CacheManager $cache) {}

    /**
     * Clears the cached pages that show the news, the lists of its archive and the sitemap.
     */
    public function clear(NewsModel $news): void
    {
        $page = PageModel::findWithDetails((int)NewsArchiveModel::findById($news->pid)?->jumpTo);
        $this->cache?->invalidateTags([
            'contao.db.tl_news.' . $news->id,
            'contao.db.tl_news_archive.' . $news->pid,
            ...($page ? ['contao.sitemap.' . $page->rootId] : []),
        ]);
    }
}
