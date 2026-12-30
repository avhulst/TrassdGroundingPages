<?php

declare(strict_types=1);

namespace Trassd\Contao\GroundingPages\SchemaEssentials\Website;

use Contao\CoreBundle\Framework\ContaoFramework;
use Contao\Date;
use Contao\PageModel;

/**
 * Die Startseite ist die Seite, die Contao unter der Root-URL ausliefert: die
 * veröffentlichte Seite mit Alias "index" direkt unter dem Startpunkt, sonst die
 * erste veröffentlichte Seite, auf die RootPageController weiterleitet.
 *
 * Ist diese Seite eine Weiterleitung, zählt wie im ForwardPageController das
 * Ziel: die Weiterleitungsseite (jumpTo), sonst die erste veröffentlichte
 * reguläre Unterseite. Verglichen wird die Seite, die tatsächlich gerendert
 * wird. Es wird nur eine Ebene verfolgt.
 */
class StartPageMatcher
{
    public function __construct(private readonly ContaoFramework $framework)
    {
    }

    public function isStartPage(PageModel $page, PageModel $root): bool
    {
        $pages = $this->framework->getAdapter(PageModel::class);
        $rootId = (int) $root->id;
        $time = Date::floorToMinute();

        // Gleiche Bedingung wie die veröffentlichten Finder des Cores (published
        // + start/stop).
        $startPage = $pages->findOneBy(
            ['tl_page.pid=?', 'tl_page.alias=?', 'tl_page.published=1', "(tl_page.start='' OR tl_page.start<=?)", "(tl_page.stop='' OR tl_page.stop>?)"],
            [$rootId, 'index', $time, $time],
        ) ?? $pages->findFirstPublishedByPid($rootId);

        if (null !== $startPage && 'forward' === $startPage->type) {
            $startPage = $startPage->jumpTo
                ? $pages->findPublishedById($startPage->jumpTo)
                : $pages->findFirstPublishedRegularByPid($startPage->id);
        }

        return null !== $startPage && (int) $startPage->id === (int) $page->id;
    }
}
