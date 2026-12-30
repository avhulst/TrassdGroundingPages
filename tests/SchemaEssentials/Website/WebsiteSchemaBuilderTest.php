<?php

declare(strict_types=1);

namespace Trassd\Contao\GroundingPages\Tests\SchemaEssentials\Website;

use Contao\CoreBundle\String\HtmlDecoder;
use Contao\PageModel;
use Contao\TestCase\ContaoTestCase;
use Symfony\Component\HttpFoundation\RequestStack;
use Trassd\Contao\GroundingPages\SchemaEssentials\Schema\BaseUrlResolver;
use Trassd\Contao\GroundingPages\SchemaEssentials\Schema\SchemaIdFactory;
use Trassd\Contao\GroundingPages\SchemaEssentials\Schema\SchemaValueNormalizer;
use Trassd\Contao\GroundingPages\SchemaEssentials\Website\LogoResolver;
use Trassd\Contao\GroundingPages\SchemaEssentials\Website\WebsiteSchemaBuilder;

class WebsiteSchemaBuilderTest extends ContaoTestCase
{
    private const array LOGO = ['@type' => 'ImageObject', 'url' => 'https://www.example.de/files/logo.png', 'width' => 200, 'height' => 200];

    public function testBuildsWebsiteAndOrganization(): void
    {
        $nodes = $this->builder(self::LOGO)->build($this->root([
            'schemaSiteName' => 'Beispiel',
            'schemaSiteAlternateName' => 'BSP',
            'schemaPublisherName' => 'Beispiel GmbH',
            'schemaPublisherSameAs' => serialize(['https://www.linkedin.com/company/beispiel', '']),
        ]));

        $this->assertSame(
            [
                '@type' => 'WebSite',
                '@id' => 'https://www.example.de/#website',
                'name' => 'Beispiel',
                'alternateName' => 'BSP',
                'url' => 'https://www.example.de/',
                'inLanguage' => 'de',
                'publisher' => ['@id' => 'https://www.example.de/#organization'],
            ],
            $nodes[SchemaIdFactory::WEBSITE_IDENTIFIER],
        );

        $this->assertSame(
            [
                '@type' => 'Organization',
                '@id' => 'https://www.example.de/#organization',
                'name' => 'Beispiel GmbH',
                'url' => 'https://www.example.de/',
                'logo' => self::LOGO,
                'sameAs' => ['https://www.linkedin.com/company/beispiel'],
            ],
            $nodes[SchemaIdFactory::PUBLISHER_IDENTIFIER],
        );
    }

    public function testFallsBackToRootTitleAndSiteName(): void
    {
        $nodes = $this->builder(null)->build($this->root(['title' => 'Startpunkt']));

        $this->assertSame('Startpunkt', $nodes[SchemaIdFactory::WEBSITE_IDENTIFIER]['name']);
        $this->assertSame('Startpunkt', $nodes[SchemaIdFactory::PUBLISHER_IDENTIFIER]['name']);
        $this->assertArrayNotHasKey('alternateName', $nodes[SchemaIdFactory::WEBSITE_IDENTIFIER]);
        $this->assertArrayNotHasKey('logo', $nodes[SchemaIdFactory::PUBLISHER_IDENTIFIER]);
        $this->assertArrayNotHasKey('sameAs', $nodes[SchemaIdFactory::PUBLISHER_IDENTIFIER]);
    }

    public function testPersonHasNoLogo(): void
    {
        $nodes = $this->builder(self::LOGO)->build($this->root(['schemaPublisherType' => 'person', 'schemaPublisherName' => 'Anna Muster']));

        $this->assertSame('Person', $nodes[SchemaIdFactory::PUBLISHER_IDENTIFIER]['@type']);
        $this->assertSame('https://www.example.de/#person', $nodes[SchemaIdFactory::PUBLISHER_IDENTIFIER]['@id']);
        $this->assertArrayNotHasKey('logo', $nodes[SchemaIdFactory::PUBLISHER_IDENTIFIER]);
        $this->assertSame(['@id' => 'https://www.example.de/#person'], $nodes[SchemaIdFactory::WEBSITE_IDENTIFIER]['publisher']);
    }

    public function testReturnsNothingWithoutAnyName(): void
    {
        $this->assertSame([], $this->builder(null)->build($this->root(['title' => ''])));
    }

    public function testDecodesEntitiesInNames(): void
    {
        $nodes = $this->builder(null)->build($this->root(['schemaSiteName' => 'Müller &amp; Söhne']));

        $this->assertSame('Müller & Söhne', $nodes[SchemaIdFactory::WEBSITE_IDENTIFIER]['name']);
    }

    /**
     * @param array<string, mixed> $properties
     */
    private function root(array $properties): PageModel
    {
        return $this->createClassWithPropertiesStub(PageModel::class, [
            'dns' => 'www.example.de',
            'useSSL' => true,
            'language' => 'de',
            'title' => 'Root',
            'schemaPublisherType' => 'organization',
            'schemaPublisherLogo' => 'uuid',
            ...$properties,
        ]);
    }

    /**
     * @param array<string, mixed>|null $logo
     */
    private function builder(array|null $logo): WebsiteSchemaBuilder
    {
        $baseUrl = new BaseUrlResolver(new RequestStack());
        $decoder = $this->createStub(HtmlDecoder::class);
        $decoder
            ->method('inputEncodedToPlainText')
            ->willReturnCallback(
                static fn (string $value): string => html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8'),
            )
        ;
        $logos = $this->createStub(LogoResolver::class);
        $logos
            ->method('resolve')
            ->willReturn($logo)
        ;

        return new WebsiteSchemaBuilder(new SchemaIdFactory($baseUrl), $baseUrl, new SchemaValueNormalizer($decoder), $logos);
    }
}
