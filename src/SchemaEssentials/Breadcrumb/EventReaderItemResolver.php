<?php

declare(strict_types=1);

namespace Trassd\Contao\GroundingPages\SchemaEssentials\Breadcrumb;

use Contao\CalendarEventsModel;
use Contao\CalendarModel;
use Contao\CoreBundle\Framework\ContaoFramework;
use Symfony\Component\DependencyInjection\Attribute\AsTaggedItem;

#[AsTaggedItem(priority: 20)]
class EventReaderItemResolver implements ReaderItemResolverInterface
{
    public function __construct(private readonly ContaoFramework $framework)
    {
    }

    public function resolveTitle(int $readerPageId, string $autoItem): string|null
    {
        $archives = $this->framework->getAdapter(CalendarModel::class)->findBy('jumpTo', $readerPageId);
        $calendarIds = null === $archives ? [] : array_map(intval(...), $archives->fetchEach('id'));

        if ([] === $calendarIds) {
            return null;
        }

        $event = $this->framework->getAdapter(CalendarEventsModel::class)->findPublishedByParentAndIdOrAlias($autoItem, $calendarIds);

        return null === $event ? null : (string) $event->title;
    }
}
