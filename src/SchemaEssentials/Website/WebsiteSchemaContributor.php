<?php

declare(strict_types=1);

namespace Trassd\Contao\GroundingPages\SchemaEssentials\Website;

use Contao\CoreBundle\Framework\ContaoFramework;
use Contao\CoreBundle\Routing\ResponseContext\JsonLd\JsonLdManager;
use Contao\PageModel;
use Trassd\Contao\GroundingPages\SchemaEssentials\Page\PageSchemaContributorInterface;

class WebsiteSchemaContributor implements PageSchemaContributorInterface
{
    public function __construct(
        private readonly ContaoFramework $framework,
        private readonly StartPageMatcher $startPageMatcher,
        private readonly WebsiteSchemaBuilder $builder,
    ) {
    }

    public function contribute(PageModel $page, JsonLdManager $jsonLdManager): void
    {
        $rootId = (int) ($page->rootId ?: $page->loadDetails()->rootId);
        $root = $this->framework->getAdapter(PageModel::class)->findById($rootId);

        if (null === $root || !$root->schemaEnable || !$this->startPageMatcher->isStartPage($page, $root)) {
            return;
        }

        $graph = $jsonLdManager->getGraphForSchema(JsonLdManager::SCHEMA_ORG);

        foreach ($this->builder->build($root) as $identifier => $jsonLd) {
            $graph->set($jsonLdManager->createSchemaOrgTypeFromArray($jsonLd), $identifier);
        }
    }
}
