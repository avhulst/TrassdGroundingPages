<?php

declare(strict_types=1);

namespace Trassd\Contao\GroundingPages\SchemaEssentials\Breadcrumb;

use Contao\CoreBundle\Framework\ContaoFramework;
use Contao\FaqCategoryModel;
use Contao\FaqModel;
use Symfony\Component\DependencyInjection\Attribute\AsTaggedItem;

#[AsTaggedItem(priority: 10)]
class FaqReaderItemResolver implements ReaderItemResolverInterface
{
    public function __construct(private readonly ContaoFramework $framework)
    {
    }

    public function resolveTitle(int $readerPageId, string $autoItem): string|null
    {
        $archives = $this->framework->getAdapter(FaqCategoryModel::class)->findBy('jumpTo', $readerPageId);
        $categoryIds = null === $archives ? [] : array_map(intval(...), $archives->fetchEach('id'));

        if ([] === $categoryIds) {
            return null;
        }

        $faq = $this->framework->getAdapter(FaqModel::class)->findPublishedByParentAndIdOrAlias($autoItem, $categoryIds);

        return null === $faq ? null : (string) $faq->question;
    }
}
