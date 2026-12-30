<?php

declare(strict_types=1);

namespace Trassd\Contao\GroundingPages\Tests\SchemaEssentials\EventListener;

use Contao\CoreBundle\Routing\ContentUrlGenerator;
use Contao\CoreBundle\Routing\PageFinder;
use Contao\Input;
use Contao\Module;
use Contao\PageModel;
use Contao\TestCase\ContaoTestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\Exception\RouteNotFoundException;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Trassd\Contao\GroundingPages\SchemaEssentials\Breadcrumb\ReaderItemResolverInterface;
use Trassd\Contao\GroundingPages\SchemaEssentials\EventListener\BreadcrumbListener;

class BreadcrumbListenerTest extends ContaoTestCase
{
    public function testReplacesLastItemWithReaderItemTitleOnPageRequiringAnItem(): void
    {
        $items = $this->listener(autoItem: 'mein-beitrag', titles: [null, 'Mein &amp; Beitrag'], requireItem: true)($this->items(), $this->module());

        $this->assertCount(3, $items);

        $last = $items[array_key_last($items)];
        $this->assertSame('Mein &amp; Beitrag', $last['link']);
        $this->assertSame('Mein &amp; Beitrag', $last['title']);
        $this->assertSame('https://www.example.de/blog/mein-beitrag', $last['href']);
        $this->assertTrue($last['isActive']);
    }

    /**
     * Liste und Leser auf derselben Seite: Die Seite bleibt als Stufe erhalten (wie
     * ?articles= im Kern).
     */
    public function testAppendsReaderItemTitleOnPageNotRequiringAnItem(): void
    {
        $items = $this->listener(autoItem: 'mein-beitrag', titles: ['Mein &amp; Beitrag'])($this->items(), $this->module());

        $this->assertCount(4, $items);

        $this->assertSame('Blog', $items[2]['link']);
        $this->assertSame('https://www.example.de/blog', $items[2]['href']);
        $this->assertFalse($items[2]['isActive']);
        $this->assertSame(['id' => 42], $items[2]['data']);

        $this->assertSame('Mein &amp; Beitrag', $items[3]['link']);
        $this->assertSame('Mein &amp; Beitrag', $items[3]['title']);
        $this->assertSame('https://www.example.de/blog/mein-beitrag', $items[3]['href']);
        $this->assertTrue($items[3]['isActive']);
        $this->assertFalse($items[3]['isRoot']);
        $this->assertSame([], $items[3]['data']);
    }

    public function testReplacesLastItemIfPageUrlCannotBeGenerated(): void
    {
        $items = $this->listener(autoItem: 'mein-beitrag', titles: ['Mein Beitrag'], pageUrl: null)($this->items(), $this->module());

        $this->assertCount(3, $items);
        $this->assertSame('Mein Beitrag', $items[2]['link']);
        $this->assertTrue($items[2]['isActive']);
    }

    public function testFirstResolverWithTitleWins(): void
    {
        $items = $this->listener(autoItem: 'x', titles: ['News-Titel', 'Event-Titel'])($this->items(), $this->module());

        $this->assertSame('News-Titel', $items[array_key_last($items)]['link']);
    }

    public function testMakesAllHrefsAbsolute(): void
    {
        $items = $this->listener(autoItem: null, titles: [])($this->items(), $this->module());

        $this->assertSame('https://www.example.de/', $items[0]['href']);
        $this->assertSame('https://www.example.de/blog', $items[1]['href']);
        $this->assertSame('Blog', $items[2]['link']);
    }

    public function testLeavesAbsoluteProtocolRelativeAndInsertTagHrefsUntouched(): void
    {
        $items = [
            ['isRoot' => false, 'isActive' => false, 'href' => 'https://other.example/x', 'title' => 'a', 'link' => 'a', 'data' => []],
            ['isRoot' => false, 'isActive' => false, 'href' => '//cdn.example/x', 'title' => 'b', 'link' => 'b', 'data' => []],
            ['isRoot' => false, 'isActive' => true, 'href' => '{{link_url::5}}', 'title' => 'c', 'link' => 'c', 'data' => []],
        ];

        $result = $this->listener(autoItem: null, titles: [])($items, $this->module());

        $this->assertSame(array_column($items, 'href'), array_column($result, 'href'));
    }

    public function testResolvesRelativeHrefAgainstBasePath(): void
    {
        $items = [['isRoot' => false, 'isActive' => false, 'href' => 'blog.html', 'title' => 'a', 'link' => 'a', 'data' => []]];

        $request = Request::create('https://www.example.de/sub/index.php/blog', server: [
            'SCRIPT_FILENAME' => '/var/www/sub/index.php',
            'SCRIPT_NAME' => '/sub/index.php',
            'PHP_SELF' => '/sub/index.php',
        ]);

        $result = $this->listener(autoItem: null, titles: [], request: $request)($items, $this->module());

        // getBasePath() ist das Verzeichnis des Front-Controllers (/sub), ohne Skriptnamen.
        $this->assertSame('https://www.example.de/sub/blog.html', $result[0]['href']);
    }

    public function testKeepsArticleVariantUntouched(): void
    {
        $items = $this->listener(autoItem: 'x', titles: ['News-Titel'], articles: 'mein-artikel')($this->items(), $this->module());

        $this->assertSame('Blog', $items[array_key_last($items)]['link']);
    }

    public function testKeepsItemsWithoutMatchingReaderItem(): void
    {
        $items = $this->listener(autoItem: 'x', titles: [null, null])($this->items(), $this->module());

        $this->assertSame('Blog', $items[array_key_last($items)]['link']);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function items(): array
    {
        return [
            ['isRoot' => true, 'isActive' => false, 'href' => '/', 'title' => 'Start', 'link' => 'Start', 'data' => []],
            ['isRoot' => false, 'isActive' => false, 'href' => '/blog', 'title' => 'Blog', 'link' => 'Blog', 'data' => []],
            ['isRoot' => false, 'isActive' => true, 'href' => '/blog/mein-beitrag', 'title' => 'Blog', 'link' => 'Blog', 'data' => ['id' => 42]],
        ];
    }

    private function module(): Module
    {
        return $this->createStub(Module::class);
    }

    /**
     * @param list<string|null> $titles
     */
    private function listener(string|null $autoItem, array $titles, string|null $articles = null, Request|null $request = null, bool $requireItem = false, string|null $pageUrl = 'https://www.example.de/blog'): BreadcrumbListener
    {
        $requestStack = new RequestStack();
        $requestStack->push($request ?? Request::create('https://www.example.de/blog/mein-beitrag'));

        $page = $this->createClassWithPropertiesStub(PageModel::class, ['id' => 42, 'requireItem' => $requireItem]);
        $pageFinder = $this->createStub(PageFinder::class);
        $pageFinder
            ->method('getCurrentPage')
            ->willReturn($page)
        ;

        $input = $this->createAdapterStub(['get']);
        $input
            ->method('get')
            ->willReturnCallback(
                static fn (string $key): string|null => match ($key) {
                    'auto_item' => $autoItem,
                    'articles' => $articles,
                    default => null,
                },
            )
        ;

        $resolvers = array_map(
            function (string|null $title): ReaderItemResolverInterface {
                $resolver = $this->createStub(ReaderItemResolverInterface::class);
                $resolver
                    ->method('resolveTitle')
                    ->willReturn($title)
                ;

                return $resolver;
            },
            $titles,
        );

        $urlGenerator = $this->createStub(ContentUrlGenerator::class);
        $urlGenerator
            ->method('generate')
            ->willReturnCallback(
                static function (object $content, array $parameters, int $referenceType) use ($page, $pageUrl): string {
                    if ($content !== $page || UrlGeneratorInterface::ABSOLUTE_URL !== $referenceType || null === $pageUrl) {
                        throw new RouteNotFoundException();
                    }

                    return $pageUrl;
                },
            )
        ;

        return new BreadcrumbListener($requestStack, $pageFinder, $this->createContaoFrameworkStub([Input::class => $input]), $urlGenerator, $resolvers);
    }
}
