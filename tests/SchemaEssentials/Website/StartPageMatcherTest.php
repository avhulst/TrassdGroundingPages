<?php

declare(strict_types=1);

namespace Trassd\Contao\GroundingPages\Tests\SchemaEssentials\Website;

use Contao\Date;
use Contao\PageModel;
use Contao\TestCase\ContaoTestCase;
use Trassd\Contao\GroundingPages\SchemaEssentials\Website\StartPageMatcher;

class StartPageMatcherTest extends ContaoTestCase
{
    public function testIndexPageIsTheStartPage(): void
    {
        $matcher = $this->matcher(index: $this->page(3), first: $this->page(2));

        $this->assertTrue($matcher->isStartPage($this->page(3), $this->page(1)));
    }

    public function testIndexPageWinsOverFirstPublishedPage(): void
    {
        $matcher = $this->matcher(index: $this->page(3), first: $this->page(2));

        $this->assertFalse($matcher->isStartPage($this->page(2), $this->page(1)));
    }

    public function testFirstPublishedPageIsTheStartPageWithoutIndex(): void
    {
        $matcher = $this->matcher(index: null, first: $this->page(2));

        $this->assertTrue($matcher->isStartPage($this->page(2), $this->page(1)));
        $this->assertFalse($matcher->isStartPage($this->page(4), $this->page(1)));
    }

    public function testNoStartPageWithoutPublishedPages(): void
    {
        $this->assertFalse($this->matcher(index: null, first: null)->isStartPage($this->page(2), $this->page(1)));
    }

    public function testIndexLookupRespectsStartAndStop(): void
    {
        $query = null;
        $adapter = $this->createAdapterStub(['findOneBy', 'findFirstPublishedByPid']);
        $adapter
            ->method('findOneBy')
            ->willReturnCallback(
                static function (array $columns, array $values) use (&$query): null {
                    $query = [$columns, $values];

                    // Die Datenbank filtert die abgelaufene index-Seite heraus.
                    return null;
                },
            )
        ;
        $adapter
            ->method('findFirstPublishedByPid')
            ->willReturn($this->page(2))
        ;

        $before = Date::floorToMinute();
        $isStartPage = (new StartPageMatcher($this->createContaoFrameworkStub([PageModel::class => $adapter])))->isStartPage($this->page(2), $this->page(1));
        $after = Date::floorToMinute();

        $this->assertTrue($isStartPage);
        $this->assertIsArray($query);

        [$columns, $values] = $query;

        $this->assertSame(
            ['tl_page.pid=?', 'tl_page.alias=?', 'tl_page.published=1', "(tl_page.start='' OR tl_page.start<=?)", "(tl_page.stop='' OR tl_page.stop>?)"],
            $columns,
        );
        $this->assertSame([1, 'index'], \array_slice($values, 0, 2));
        $this->assertCount(4, $values);
        $this->assertSame($values[2], $values[3]);
        $this->assertGreaterThanOrEqual($before, $values[2]);
        $this->assertLessThanOrEqual($after, $values[2]);
    }

    public function testForwardStartPageWithTargetFollowsTheTarget(): void
    {
        $forward = $this->page(3, ['type' => 'forward', 'jumpTo' => 7]);
        $adapter = $this->createAdapterMock(['findOneBy', 'findFirstPublishedByPid', 'findPublishedById', 'findFirstPublishedRegularByPid']);
        $adapter
            ->method('findOneBy')
            ->willReturn($forward)
        ;

        $adapter
            ->method('findPublishedById')
            ->with(7)
            ->willReturn($this->page(7))
        ;

        $adapter
            ->expects($this->never())
            ->method('findFirstPublishedRegularByPid')
        ;

        $matcher = new StartPageMatcher($this->createContaoFrameworkStub([PageModel::class => $adapter]));

        $this->assertTrue($matcher->isStartPage($this->page(7), $this->page(1)));
        $this->assertFalse($matcher->isStartPage($this->page(3), $this->page(1)));
    }

    public function testForwardStartPageWithoutTargetFollowsTheFirstRegularSubpage(): void
    {
        $forward = $this->page(2, ['type' => 'forward', 'jumpTo' => 0]);
        $adapter = $this->createAdapterMock(['findOneBy', 'findFirstPublishedByPid', 'findPublishedById', 'findFirstPublishedRegularByPid']);
        $adapter
            ->method('findOneBy')
            ->willReturn(null)
        ;

        $adapter
            ->method('findFirstPublishedByPid')
            ->willReturn($forward)
        ;

        $adapter
            ->method('findFirstPublishedRegularByPid')
            ->with(2)
            ->willReturn($this->page(5))
        ;

        $adapter
            ->expects($this->never())
            ->method('findPublishedById')
        ;

        $matcher = new StartPageMatcher($this->createContaoFrameworkStub([PageModel::class => $adapter]));

        $this->assertTrue($matcher->isStartPage($this->page(5), $this->page(1)));
        $this->assertFalse($matcher->isStartPage($this->page(2), $this->page(1)));
    }

    public function testForwardStartPageWithoutReachableTargetHasNoStartPage(): void
    {
        $adapter = $this->createConfiguredAdapterStub([
            'findOneBy' => $this->page(3, ['type' => 'forward', 'jumpTo' => 7]),
            'findPublishedById' => null,
        ]);

        $matcher = new StartPageMatcher($this->createContaoFrameworkStub([PageModel::class => $adapter]));

        $this->assertFalse($matcher->isStartPage($this->page(3), $this->page(1)));
    }

    /**
     * @param array<string, mixed> $properties
     */
    private function page(int $id, array $properties = []): PageModel
    {
        return $this->createClassWithPropertiesStub(PageModel::class, ['id' => $id, 'type' => 'regular', ...$properties]);
    }

    private function matcher(PageModel|null $index, PageModel|null $first): StartPageMatcher
    {
        $adapter = $this->createConfiguredAdapterStub([
            'findOneBy' => $index,
            'findFirstPublishedByPid' => $first,
        ]);

        return new StartPageMatcher($this->createContaoFrameworkStub([PageModel::class => $adapter]));
    }
}
