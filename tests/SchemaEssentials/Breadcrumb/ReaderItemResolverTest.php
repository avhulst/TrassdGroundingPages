<?php

declare(strict_types=1);

namespace Trassd\Contao\GroundingPages\Tests\SchemaEssentials\Breadcrumb;

use Contao\CalendarEventsModel;
use Contao\CalendarModel;
use Contao\FaqCategoryModel;
use Contao\FaqModel;
use Contao\Model;
use Contao\Model\Collection;
use Contao\NewsArchiveModel;
use Contao\NewsModel;
use Contao\TestCase\ContaoTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Trassd\Contao\GroundingPages\SchemaEssentials\Breadcrumb\EventReaderItemResolver;
use Trassd\Contao\GroundingPages\SchemaEssentials\Breadcrumb\FaqReaderItemResolver;
use Trassd\Contao\GroundingPages\SchemaEssentials\Breadcrumb\NewsReaderItemResolver;

class ReaderItemResolverTest extends ContaoTestCase
{
    /**
     * @return iterable<string, array{class-string, class-string<Model>, class-string<Model>, string}>
     */
    public static function resolverProvider(): iterable
    {
        yield 'news' => [NewsReaderItemResolver::class, NewsModel::class, NewsArchiveModel::class, 'headline'];
        yield 'events' => [EventReaderItemResolver::class, CalendarEventsModel::class, CalendarModel::class, 'title'];
        yield 'faq' => [FaqReaderItemResolver::class, FaqModel::class, FaqCategoryModel::class, 'question'];
    }

    /**
     * @param class-string<Model> $modelClass
     * @param class-string<Model> $archiveClass
     */
    #[DataProvider('resolverProvider')]
    public function testResolvesTitleOfPublishedItemInArchivesPointingToThePage(string $resolverClass, string $modelClass, string $archiveClass, string $titleField): void
    {
        $archives = $this->createConfiguredStub(Collection::class, ['fetchEach' => ['3', '4']]);

        $archiveAdapter = $this->createAdapterMock(['findBy']);
        $archiveAdapter
            ->expects($this->once())
            ->method('findBy')
            ->with('jumpTo', 42)
            ->willReturn($archives)
        ;

        $item = $this->createClassWithPropertiesStub($modelClass, [$titleField => 'Mein Beitrag']);
        $adapter = $this->createAdapterMock(['findPublishedByParentAndIdOrAlias']);
        $adapter
            ->expects($this->once())
            ->method('findPublishedByParentAndIdOrAlias')
            ->with('mein-beitrag', [3, 4])
            ->willReturn($item)
        ;

        $resolver = new $resolverClass($this->createContaoFrameworkStub([$modelClass => $adapter, $archiveClass => $archiveAdapter]));

        $this->assertSame('Mein Beitrag', $resolver->resolveTitle(42, 'mein-beitrag'));
    }

    /**
     * @param class-string<Model> $modelClass
     * @param class-string<Model> $archiveClass
     */
    #[DataProvider('resolverProvider')]
    public function testReturnsNullWithoutArchivePointingToThePage(string $resolverClass, string $modelClass, string $archiveClass, string ...$unused): void
    {
        $adapter = $this->createAdapterMock(['findPublishedByParentAndIdOrAlias']);
        $adapter
            ->expects($this->never())
            ->method('findPublishedByParentAndIdOrAlias')
        ;

        $resolver = new $resolverClass($this->createContaoFrameworkStub([
            $modelClass => $adapter,
            $archiveClass => $this->createConfiguredAdapterStub(['findBy' => null]),
        ]));

        $this->assertNull($resolver->resolveTitle(42, 'mein-beitrag'));
    }

    /**
     * @param class-string<Model> $modelClass
     * @param class-string<Model> $archiveClass
     */
    #[DataProvider('resolverProvider')]
    public function testReturnsNullWhenNoPublishedItemMatches(string $resolverClass, string $modelClass, string $archiveClass, string ...$unused): void
    {
        $archives = $this->createConfiguredStub(Collection::class, ['fetchEach' => ['3']]);

        $resolver = new $resolverClass($this->createContaoFrameworkStub([
            $modelClass => $this->createConfiguredAdapterStub(['findPublishedByParentAndIdOrAlias' => null]),
            $archiveClass => $this->createConfiguredAdapterStub(['findBy' => $archives]),
        ]));

        $this->assertNull($resolver->resolveTitle(42, 'unveroeffentlicht'));
    }
}
