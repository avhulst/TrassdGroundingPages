<?php

declare(strict_types=1);

namespace Trassd\Contao\GroundingPages\Tests\SchemaEssentials\Author;

use Contao\CoreBundle\Routing\ContentUrlGenerator;
use Contao\CoreBundle\Routing\Page\PageRegistry;
use Contao\CoreBundle\String\HtmlDecoder;
use Contao\PageModel;
use Contao\TestCase\ContaoTestCase;
use Contao\UserModel;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\Exception\RouteNotFoundException;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Trassd\Contao\GroundingPages\SchemaEssentials\Author\AuthorPersonFactory;
use Trassd\Contao\GroundingPages\SchemaEssentials\Schema\BaseUrlResolver;
use Trassd\Contao\GroundingPages\SchemaEssentials\Schema\SchemaIdFactory;
use Trassd\Contao\GroundingPages\SchemaEssentials\Schema\SchemaValueNormalizer;

class AuthorPersonFactoryTest extends ContaoTestCase
{
    private const string URL = 'https://www.example.de/autoren/anna';

    public function testBuildsFullPerson(): void
    {
        $person = $this->factory()->create($this->user([
            'schemaAuthorJobTitle' => 'Redakteurin',
            'schemaAuthorSameAs' => serialize(['https://www.linkedin.com/in/anna']),
        ]));

        $this->assertSame(
            [
                '@type' => 'Person',
                '@id' => self::URL.'#person',
                'name' => 'Anna Muster',
                'url' => self::URL,
                'jobTitle' => 'Redakteurin',
                'sameAs' => ['https://www.linkedin.com/in/anna'],
            ],
            $person,
        );
    }

    public function testNeverContainsTheEmailAddress(): void
    {
        $person = $this->factory()->create($this->user(['email' => 'anna@example.de']));

        $this->assertNotNull($person);
        $this->assertStringNotContainsString('anna@example.de', (string) json_encode($person));
    }

    public function testDropsEmptySameAsRows(): void
    {
        $person = $this->factory()->create($this->user(['schemaAuthorSameAs' => serialize(['', '  '])]));

        $this->assertNotNull($person);
        $this->assertArrayNotHasKey('sameAs', $person);
        $this->assertArrayNotHasKey('jobTitle', $person);
    }

    public function testReturnsNullWithoutAuthorPage(): void
    {
        $this->assertNull($this->factory()->create($this->user(['schemaAuthorPage' => 0])));
    }

    public function testReturnsNullForUnpublishedAuthorPage(): void
    {
        $this->assertNull($this->factory(pagePublished: false)->create($this->user([])));
    }

    public function testReturnsNullWithoutName(): void
    {
        $this->assertNull($this->factory()->create($this->user(['name' => ''])));
    }

    public function testReturnsNullForUnroutableAuthorPage(): void
    {
        $this->assertNull($this->factory(routable: false, pageProperties: ['type' => 'folder'])->create($this->user([])));
    }

    public function testReturnsNullForRootPageAsAuthorPage(): void
    {
        $this->assertNull($this->factory(pageProperties: ['type' => 'root'])->create($this->user([])));
    }

    public function testReturnsNullForAuthorPageThatRequiresAnItem(): void
    {
        $this->assertNull($this->factory(pageProperties: ['requireItem' => '1'])->create($this->user([])));
    }

    public function testReturnsNullWhenTheUrlCannotBeGenerated(): void
    {
        $this->assertNull($this->factory(urlException: new RouteNotFoundException('No route'))->create($this->user([])));
    }

    /**
     * @param array<string, mixed> $properties
     */
    private function user(array $properties): UserModel
    {
        return $this->createClassWithPropertiesStub(UserModel::class, [
            'id' => 3,
            'name' => 'Anna Muster',
            'schemaAuthorPage' => 12,
            ...$properties,
        ]);
    }

    /**
     * @param array<string, mixed> $pageProperties
     */
    private function factory(bool $pagePublished = true, bool $routable = true, array $pageProperties = [], \Throwable|null $urlException = null): AuthorPersonFactory
    {
        $page = $this->createClassWithPropertiesStub(PageModel::class, ['id' => 12, 'type' => 'regular', 'requireItem' => '', ...$pageProperties]);
        $framework = $this->createContaoFrameworkStub([
            PageModel::class => $this->createConfiguredAdapterStub(['findPublishedById' => $pagePublished ? $page : null]),
        ]);

        $urlGenerator = $this->createStub(ContentUrlGenerator::class);
        $urlGenerator
            ->method('generate')
            ->willReturnCallback(
                static function (object $content, array $parameters, int $type) use ($urlException): string {
                    if (null !== $urlException) {
                        throw $urlException;
                    }

                    return UrlGeneratorInterface::ABSOLUTE_URL === $type ? self::URL : '/relative';
                },
            )
        ;

        $pageRegistry = $this->createConfiguredStub(PageRegistry::class, ['isRoutable' => $routable]);

        $decoder = $this->createStub(HtmlDecoder::class);
        $decoder
            ->method('inputEncodedToPlainText')
            ->willReturnArgument(0)
        ;

        return new AuthorPersonFactory(
            $framework,
            $urlGenerator,
            $pageRegistry,
            new SchemaIdFactory(new BaseUrlResolver(new RequestStack())),
            new SchemaValueNormalizer($decoder),
        );
    }
}
