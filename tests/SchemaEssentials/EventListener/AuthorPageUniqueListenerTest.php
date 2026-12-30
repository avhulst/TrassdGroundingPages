<?php

declare(strict_types=1);

namespace Trassd\Contao\GroundingPages\Tests\SchemaEssentials\EventListener;

use Contao\DataContainer;
use Contao\TestCase\ContaoTestCase;
use Contao\UserModel;
use Symfony\Contracts\Translation\TranslatorInterface;
use Trassd\Contao\GroundingPages\SchemaEssentials\EventListener\AuthorPageUniqueListener;

class AuthorPageUniqueListenerTest extends ContaoTestCase
{
    public function testAcceptsFreePage(): void
    {
        $this->assertSame('12', $this->listener(null)('12', $this->dc(3)));
    }

    public function testAcceptsEmptyValueWithoutLookup(): void
    {
        $this->assertSame('0', $this->listener(null, expectLookup: false)('0', $this->dc(3)));
    }

    public function testRejectsPageOfAnotherUser(): void
    {
        $other = $this->createClassWithPropertiesStub(UserModel::class, ['id' => 9, 'name' => 'Anna Muster']);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Die Seite ist bereits die Autorenseite von Anna Muster.');

        $this->listener($other)('12', $this->dc(3));
    }

    private function dc(int $id): DataContainer
    {
        return $this->createClassWithPropertiesStub(DataContainer::class, ['id' => $id]);
    }

    private function listener(UserModel|null $existing, bool $expectLookup = true): AuthorPageUniqueListener
    {
        $adapter = $this->createAdapterMock(['findOneBy']);
        $adapter
            ->expects($expectLookup ? $this->once() : $this->never())
            ->method('findOneBy')
            ->with(['tl_user.schemaAuthorPage=?', 'tl_user.id!=?'], [12, 3])
            ->willReturn($existing)
        ;

        $translator = $this->createStub(TranslatorInterface::class);
        $translator
            ->method('trans')
            ->willReturnCallback(
                static fn (string $id, array $parameters): string => \sprintf('Die Seite ist bereits die Autorenseite von %s.', ...$parameters),
            )
        ;

        return new AuthorPageUniqueListener($this->createContaoFrameworkStub([UserModel::class => $adapter]), $translator);
    }
}
