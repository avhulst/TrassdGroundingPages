<?php

declare(strict_types=1);

namespace Trassd\Contao\GroundingPages\Tests\SchemaEssentials\EventListener;

use Contao\CoreBundle\Event\JsonLdEvent;
use Contao\CoreBundle\Routing\PageFinder;
use Contao\CoreBundle\Routing\ResponseContext\JsonLd\JsonLdManager;
use Contao\CoreBundle\Routing\ResponseContext\ResponseContext;
use Contao\PageModel;
use Contao\TestCase\ContaoTestCase;
use Trassd\Contao\GroundingPages\SchemaEssentials\EventListener\PageSchemaListener;
use Trassd\Contao\GroundingPages\SchemaEssentials\Page\PageSchemaContributorInterface;

class PageSchemaListenerTest extends ContaoTestCase
{
    public function testCallsEveryContributorWithPageAndManager(): void
    {
        $page = $this->createClassWithPropertiesStub(PageModel::class, ['id' => 5]);
        [$event, $manager] = $this->event(withManager: true);

        $first = $this->createMock(PageSchemaContributorInterface::class);
        $first
            ->expects($this->once())
            ->method('contribute')
            ->with($page, $manager)
        ;
        $second = $this->createMock(PageSchemaContributorInterface::class);
        $second
            ->expects($this->once())
            ->method('contribute')
            ->with($page, $manager)
        ;

        (new PageSchemaListener($this->pageFinder($page), [$first, $second]))($event);
    }

    public function testDoesNothingWithoutJsonLdManager(): void
    {
        [$event] = $this->event(withManager: false);
        $contributor = $this->createMock(PageSchemaContributorInterface::class);
        $contributor
            ->expects($this->never())
            ->method('contribute')
        ;

        (new PageSchemaListener($this->pageFinder($this->createClassWithPropertiesStub(PageModel::class)), [$contributor]))($event);
    }

    public function testDoesNothingWithoutCurrentPage(): void
    {
        [$event] = $this->event(withManager: true);
        $contributor = $this->createMock(PageSchemaContributorInterface::class);
        $contributor
            ->expects($this->never())
            ->method('contribute')
        ;

        (new PageSchemaListener($this->pageFinder(null), [$contributor]))($event);
    }

    /**
     * @return array{JsonLdEvent, JsonLdManager|null}
     */
    private function event(bool $withManager): array
    {
        $context = new ResponseContext();
        $manager = null;

        if ($withManager) {
            $manager = new JsonLdManager($context);
            $context->add($manager);
        }

        $event = new JsonLdEvent();
        $event->setResponseContext($context);

        return [$event, $manager];
    }

    private function pageFinder(PageModel|null $page): PageFinder
    {
        $finder = $this->createStub(PageFinder::class);
        $finder
            ->method('getCurrentPage')
            ->willReturn($page)
        ;

        return $finder;
    }
}
