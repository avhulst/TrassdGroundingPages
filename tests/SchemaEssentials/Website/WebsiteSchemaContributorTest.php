<?php

declare(strict_types=1);

namespace Trassd\Contao\GroundingPages\Tests\SchemaEssentials\Website;

use Contao\CoreBundle\Routing\ResponseContext\JsonLd\JsonLdManager;
use Contao\CoreBundle\Routing\ResponseContext\ResponseContext;
use Contao\PageModel;
use Contao\TestCase\ContaoTestCase;
use Trassd\Contao\GroundingPages\SchemaEssentials\Schema\SchemaIdFactory;
use Trassd\Contao\GroundingPages\SchemaEssentials\Website\StartPageMatcher;
use Trassd\Contao\GroundingPages\SchemaEssentials\Website\WebsiteSchemaBuilder;
use Trassd\Contao\GroundingPages\SchemaEssentials\Website\WebsiteSchemaContributor;

class WebsiteSchemaContributorTest extends ContaoTestCase
{
    private const array NODES = [
        SchemaIdFactory::WEBSITE_IDENTIFIER => ['@type' => 'WebSite', '@id' => 'https://www.example.de/#website', 'name' => 'Beispiel'],
        SchemaIdFactory::PUBLISHER_IDENTIFIER => ['@type' => 'Organization', '@id' => 'https://www.example.de/#organization', 'name' => 'Beispiel GmbH'],
    ];

    public function testAddsNodesOnTheStartPage(): void
    {
        $manager = $this->manager();

        $this->contributor(enabled: true, isStartPage: true)->contribute($this->page(), $manager);

        $this->assertEqualsCanonicalizing(
            array_values(self::NODES),
            $manager->getGraphForSchema(JsonLdManager::SCHEMA_ORG)->toArray()['@graph'],
        );
    }

    public function testRunningTwiceDoesNotDuplicateNodes(): void
    {
        $manager = $this->manager();
        $contributor = $this->contributor(enabled: true, isStartPage: true);

        $contributor->contribute($this->page(), $manager);
        $contributor->contribute($this->page(), $manager);

        $this->assertCount(2, $manager->getGraphForSchema(JsonLdManager::SCHEMA_ORG)->getNodes());
    }

    public function testDoesNothingWhenDisabledAtTheRootPage(): void
    {
        $manager = $this->manager();

        $this->contributor(enabled: false, isStartPage: true)->contribute($this->page(), $manager);

        $this->assertSame([], $manager->getGraphForSchema(JsonLdManager::SCHEMA_ORG)->getNodes());
    }

    public function testDoesNothingOnOtherPages(): void
    {
        $manager = $this->manager();

        $this->contributor(enabled: true, isStartPage: false)->contribute($this->page(), $manager);

        $this->assertSame([], $manager->getGraphForSchema(JsonLdManager::SCHEMA_ORG)->getNodes());
    }

    private function page(): PageModel
    {
        return $this->createClassWithPropertiesStub(PageModel::class, ['id' => 2, 'rootId' => 1]);
    }

    private function manager(): JsonLdManager
    {
        return new JsonLdManager(new ResponseContext());
    }

    private function contributor(bool $enabled, bool $isStartPage): WebsiteSchemaContributor
    {
        $root = $this->createClassWithPropertiesStub(PageModel::class, ['id' => 1, 'schemaEnable' => $enabled]);
        $framework = $this->createContaoFrameworkStub([
            PageModel::class => $this->createConfiguredAdapterStub(['findById' => $root]),
        ]);
        $matcher = $this->createStub(StartPageMatcher::class);
        $matcher
            ->method('isStartPage')
            ->willReturn($isStartPage)
        ;
        $builder = $this->createStub(WebsiteSchemaBuilder::class);
        $builder
            ->method('build')
            ->willReturn(self::NODES)
        ;

        return new WebsiteSchemaContributor($framework, $matcher, $builder);
    }
}
