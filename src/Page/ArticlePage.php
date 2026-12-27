<?php

declare(strict_types=1);

namespace BirchSeek\Contao\Page;

use Contao\CoreBundle\DependencyInjection\Attribute\AsHook;
use Contao\CoreBundle\Image\Studio\Studio;
use Contao\CoreBundle\Routing\ContentUrlGenerator;
use Contao\CoreBundle\Routing\ResponseContext\JsonLd\JsonLdManager;
use Contao\CoreBundle\Routing\ResponseContext\ResponseContextAccessor;
use Contao\Module;
use Contao\ModuleNewsReader;
use Contao\NewsArchiveModel;
use Contao\NewsModel;
use Contao\Template;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * Adds the structured data and the social tags of an article to the page that shows it.
 */
final class ArticlePage
{
    private const ATTRIBUTE = '_birchseek_tags';

    public function __construct(
        private readonly RequestStack $requests,
        private readonly ResponseContextAccessor $responseContext,
        private readonly ContentUrlGenerator $urls,
        private readonly Studio $studio
    ) {}

    /**
     * @param array<string, mixed> $row
     */
    #[AsHook('parseArticles')]
    public function collectTags(Template $template, array $row, Module $module): void
    {
        $request = $this->requests->getMainRequest();
        $news = NewsModel::findById($row['id']);
        if (!$request || !$news || !($row['birchseekId'] ?? '') || !$module instanceof ModuleNewsReader) {
            return;
        }
        $image = $this->imageUrl($news, $request);
        $request->attributes->set(self::ATTRIBUTE, new PageTags([
            'og:type' => 'article',
            'og:title' => html_entity_decode($news->pageTitle ?: $news->headline),
            'og:description' => html_entity_decode((string)$news->description),
            'og:url' => $this->urls->generate($news, [], UrlGeneratorInterface::ABSOLUTE_URL),
            'og:image' => $image,
            'og:image:alt' => $image === '' ? '' : html_entity_decode((string)$news->alt),
            'twitter:card' => $image === '' ? '' : 'summary_large_image',
        ], (string)$row['birchseekSchema']));

        if ($row['birchseekSchema']) {
            $this->hideContaoSchema($news);
        }
    }

    #[AsEventListener]
    public function addTags(ResponseEvent $event): void
    {
        $tags = $event->getRequest()->attributes->get(self::ATTRIBUTE);
        $response = $event->getResponse();
        $html = $response->getContent();
        if ($tags instanceof PageTags && $event->isMainRequest() && $response->isOk() && is_string($html)) {
            $response->setContent($tags->addTo($html));
        }
    }

    /**
     * Contao describes each news as an article of its own. Two descriptions of one article contradict each other.
     */
    private function hideContaoSchema(NewsModel $news): void
    {
        $context = $this->responseContext->getResponseContext();
        if ($context?->has(JsonLdManager::class)) {
            $type = NewsArchiveModel::findById($news->pid)->jsonLdType ?? 'NewsArticle';
            $context->get(JsonLdManager::class)
                ->getGraphForSchema(JsonLdManager::SCHEMA_ORG)
                ->hide('Spatie\SchemaOrg\\' . $type, '#/schema/news/' . $news->id);
        }
    }

    private function imageUrl(NewsModel $news, Request $request): string
    {
        $figure = $news->addImage
            ? $this->studio->createFigureBuilder()->fromUuid($news->singleSRC ?: '')->buildIfResourceExists()
            : null;

        return $figure ? $request->getUriForPath('/' . ltrim($figure->getImage()->getImageSrc(true), '/')) : '';
    }
}
