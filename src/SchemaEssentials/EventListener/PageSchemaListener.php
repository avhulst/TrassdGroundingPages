<?php

declare(strict_types=1);

namespace Trassd\Contao\GroundingPages\SchemaEssentials\EventListener;

use Contao\CoreBundle\Event\JsonLdEvent;
use Contao\CoreBundle\Routing\PageFinder;
use Contao\CoreBundle\Routing\ResponseContext\JsonLd\JsonLdManager;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Trassd\Contao\GroundingPages\SchemaEssentials\Page\PageSchemaContributorInterface;

/**
 * JsonLdEvent feuert direkt vor der Ausgabe des Graphen, unter klassischen und
 * Twig-Layouts und nachdem der gesamte Inhalt gerendert ist.
 */
#[AsEventListener]
class PageSchemaListener
{
    /**
     * @param iterable<PageSchemaContributorInterface> $contributors
     */
    public function __construct(
        private readonly PageFinder $pageFinder,
        #[AutowireIterator(PageSchemaContributorInterface::TAG)]
        private readonly iterable $contributors,
    ) {
    }

    public function __invoke(JsonLdEvent $event): void
    {
        $responseContext = $event->getResponseContext();

        if (!$responseContext->has(JsonLdManager::class)) {
            return;
        }

        $page = $this->pageFinder->getCurrentPage();

        if (null === $page) {
            return;
        }

        $jsonLdManager = $responseContext->get(JsonLdManager::class);

        foreach ($this->contributors as $contributor) {
            $contributor->contribute($page, $jsonLdManager);
        }
    }
}
