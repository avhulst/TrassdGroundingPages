<?php

declare(strict_types=1);

namespace Trassd\Contao\GroundingPages\Tests\SchemaEssentials\Schema;

use Contao\PageModel;
use Contao\TestCase\ContaoTestCase;
use Symfony\Component\HttpFoundation\RequestStack;
use Trassd\Contao\GroundingPages\SchemaEssentials\Schema\BaseUrlResolver;
use Trassd\Contao\GroundingPages\SchemaEssentials\Schema\SchemaIdFactory;

class SchemaIdFactoryTest extends ContaoTestCase
{
    public function testWebsiteAndPublisherIds(): void
    {
        $ids = new SchemaIdFactory(new BaseUrlResolver(new RequestStack()));

        $this->assertSame('https://www.example.de/#website', $ids->website($this->root('organization')));
        $this->assertSame('https://www.example.de/#organization', $ids->publisher($this->root('organization')));
        $this->assertSame('https://www.example.de/#person', $ids->publisher($this->root('person')));
    }

    public function testTwoRootsOnTheSameDomainShareIds(): void
    {
        $ids = new SchemaIdFactory(new BaseUrlResolver(new RequestStack()));

        $this->assertSame($ids->website($this->root('organization', 'de')), $ids->website($this->root('organization', 'en')));
        $this->assertSame($ids->publisher($this->root('organization', 'de')), $ids->publisher($this->root('organization', 'en')));
    }

    public function testAuthorAndProfileIds(): void
    {
        $ids = new SchemaIdFactory(new BaseUrlResolver(new RequestStack()));

        $this->assertSame('https://www.example.de/autoren/anna#person', $ids->authorPerson('https://www.example.de/autoren/anna'));
        $this->assertSame('#/schema/profile/7', $ids->profileIdentifier(7));
    }

    private function root(string $publisherType, string $language = 'de'): PageModel
    {
        return $this->createClassWithPropertiesStub(PageModel::class, [
            'dns' => 'www.example.de',
            'useSSL' => true,
            'language' => $language,
            'schemaPublisherType' => $publisherType,
        ]);
    }
}
