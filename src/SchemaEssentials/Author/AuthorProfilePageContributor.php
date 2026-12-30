<?php

declare(strict_types=1);

namespace Trassd\Contao\GroundingPages\SchemaEssentials\Author;

use Contao\CoreBundle\Framework\ContaoFramework;
use Contao\CoreBundle\Routing\ResponseContext\JsonLd\JsonLdManager;
use Contao\PageModel;
use Contao\UserModel;
use Trassd\Contao\GroundingPages\SchemaEssentials\Page\PageSchemaContributorInterface;
use Trassd\Contao\GroundingPages\SchemaEssentials\Schema\SchemaIdFactory;

/**
 * Auf die Autorenseite gehört eine ProfilePage mit der Person als mainEntity. Der
 * WebPage-Knoten des Kerns bleibt daneben bestehen (siehe Spec, "Bewusste Abweichung").
 */
class AuthorProfilePageContributor implements PageSchemaContributorInterface
{
    public function __construct(
        private readonly ContaoFramework $framework,
        private readonly AuthorPersonFactory $personFactory,
        private readonly SchemaIdFactory $ids,
    ) {
    }

    public function contribute(PageModel $page, JsonLdManager $jsonLdManager): void
    {
        $user = $this->framework->getAdapter(UserModel::class)->findOneBy(['tl_user.schemaAuthorPage=?', 'tl_user.disable=?'], [(int) $page->id, 0]);

        if (null === $user) {
            return;
        }

        $person = $this->personFactory->create($user);

        if (null === $person) {
            return;
        }

        $jsonLdManager->getGraphForSchema(JsonLdManager::SCHEMA_ORG)->set(
            $jsonLdManager->createSchemaOrgTypeFromArray([
                '@type' => 'ProfilePage',
                'url' => $person['url'],
                'mainEntity' => $person,
            ]),
            $this->ids->profileIdentifier((int) $user->id),
        );
    }
}
