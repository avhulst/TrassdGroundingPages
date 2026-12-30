<?php

declare(strict_types=1);

namespace Trassd\Contao\GroundingPages\SchemaEssentials\Breadcrumb;

use Contao\CoreBundle\Framework\ContaoFramework;
use Contao\NewsArchiveModel;
use Contao\NewsModel;
use Symfony\Component\DependencyInjection\Attribute\AsTaggedItem;

#[AsTaggedItem(priority: 30)]
class NewsReaderItemResolver implements ReaderItemResolverInterface
{
    public function __construct(private readonly ContaoFramework $framework)
    {
    }

    public function resolveTitle(int $readerPageId, string $autoItem): string|null
    {
        $archives = $this->framework->getAdapter(NewsArchiveModel::class)->findBy('jumpTo', $readerPageId);
        $archiveIds = null === $archives ? [] : array_map(intval(...), $archives->fetchEach('id'));

        if ([] === $archiveIds) {
            return null;
        }

        $news = $this->framework->getAdapter(NewsModel::class)->findPublishedByParentAndIdOrAlias($autoItem, $archiveIds);

        return null === $news ? null : (string) $news->headline;
    }
}
