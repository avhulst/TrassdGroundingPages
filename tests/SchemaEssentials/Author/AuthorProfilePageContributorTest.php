<?php

declare(strict_types=1);

namespace Trassd\Contao\GroundingPages\Tests\SchemaEssentials\Author;

use Contao\CoreBundle\Routing\ResponseContext\JsonLd\JsonLdManager;
use Contao\CoreBundle\Routing\ResponseContext\ResponseContext;
use Contao\PageModel;
use Contao\TestCase\ContaoTestCase;
use Contao\UserModel;
use Symfony\Component\HttpFoundation\RequestStack;
use Trassd\Contao\GroundingPages\SchemaEssentials\Author\AuthorPersonFactory;
use Trassd\Contao\GroundingPages\SchemaEssentials\Author\AuthorProfilePageContributor;
use Trassd\Contao\GroundingPages\SchemaEssentials\Schema\BaseUrlResolver;
use Trassd\Contao\GroundingPages\SchemaEssentials\Schema\SchemaIdFactory;

class AuthorProfilePageContributorTest extends ContaoTestCase
{
    private const array PERSON = [
        '@type' => 'Person',
        '@id' => 'https://www.example.de/autoren/anna#person',
        'name' => 'Anna Muster',
        'url' => 'https://www.example.de/autoren/anna',
    ];

    public function testAddsProfilePageWithPersonAsMainEntity(): void
    {
        $manager = new JsonLdManager(new ResponseContext());

        $this->contributor(user: true, person: self::PERSON)->contribute($this->page(), $manager);

        $this->assertSame(
            [[
                '@type' => 'ProfilePage',
                'url' => 'https://www.example.de/autoren/anna',
                'mainEntity' => self::PERSON,
            ]],
            $manager->getGraphForSchema(JsonLdManager::SCHEMA_ORG)->toArray()['@graph'],
        );
    }

    public function testDoesNothingWithoutActiveUserForThePage(): void
    {
        $manager = new JsonLdManager(new ResponseContext());

        $this->contributor(user: false, person: self::PERSON)->contribute($this->page(), $manager);

        $this->assertSame([], $manager->getGraphForSchema(JsonLdManager::SCHEMA_ORG)->getNodes());
    }

    public function testDoesNothingWhenThePersonCannotBeBuilt(): void
    {
        $manager = new JsonLdManager(new ResponseContext());

        $this->contributor(user: true, person: null)->contribute($this->page(), $manager);

        $this->assertSame([], $manager->getGraphForSchema(JsonLdManager::SCHEMA_ORG)->getNodes());
    }

    private function page(): PageModel
    {
        return $this->createClassWithPropertiesStub(PageModel::class, ['id' => 12]);
    }

    /**
     * @param array<string, mixed>|null $person
     */
    private function contributor(bool $user, array|null $person): AuthorProfilePageContributor
    {
        $adapter = $this->createAdapterMock(['findOneBy']);
        $adapter
            ->expects($this->once())
            ->method('findOneBy')
            ->with(['tl_user.schemaAuthorPage=?', 'tl_user.disable=?'], [12, 0])
            ->willReturn($user ? $this->createClassWithPropertiesStub(UserModel::class, ['id' => 3]) : null)
        ;

        $factory = $this->createStub(AuthorPersonFactory::class);
        $factory
            ->method('create')
            ->willReturn($person)
        ;

        return new AuthorProfilePageContributor(
            $this->createContaoFrameworkStub([UserModel::class => $adapter]),
            $factory,
            new SchemaIdFactory(new BaseUrlResolver(new RequestStack())),
        );
    }
}
