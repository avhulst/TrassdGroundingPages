<?php

declare(strict_types=1);

namespace Trassd\Contao\GroundingPages\SchemaEssentials\Page;

use Contao\CoreBundle\Routing\ResponseContext\JsonLd\JsonLdManager;
use Contao\PageModel;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * Fügt einer Seite eigene schema.org-Knoten hinzu. Ein Contributor ändert nie
 * fremde Knoten und setzt seine Knoten mit festem Identifier (Graph::set), damit
 * ein doppelter Aufruf nichts verdoppelt.
 */
#[AutoconfigureTag(self::TAG)]
interface PageSchemaContributorInterface
{
    public const TAG = 'trassd_grounding_pages.page_schema_contributor';

    public function contribute(PageModel $page, JsonLdManager $jsonLdManager): void;
}
