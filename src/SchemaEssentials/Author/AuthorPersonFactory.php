<?php

declare(strict_types=1);

namespace Trassd\Contao\GroundingPages\SchemaEssentials\Author;

use Contao\CoreBundle\Framework\ContaoFramework;
use Contao\CoreBundle\Routing\ContentUrlGenerator;
use Contao\CoreBundle\Routing\Page\PageRegistry;
use Contao\PageModel;
use Contao\UserModel;
use Symfony\Component\Routing\Exception\ExceptionInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Trassd\Contao\GroundingPages\SchemaEssentials\Schema\SchemaIdFactory;
use Trassd\Contao\GroundingPages\SchemaEssentials\Schema\SchemaValueNormalizer;

/**
 * Baut die Person eines News-Autors. Dieselbe @id steht im NewsArticle (author)
 * und auf der Autorenseite (ProfilePage.mainEntity). Gibt ausschließlich Name,
 * URL, Berufsbezeichnung und Profile aus – nie die E-Mail-Adresse.
 */
class AuthorPersonFactory
{
    public function __construct(
        private readonly ContaoFramework $framework,
        private readonly ContentUrlGenerator $urlGenerator,
        private readonly PageRegistry $pageRegistry,
        private readonly SchemaIdFactory $ids,
        private readonly SchemaValueNormalizer $values,
    ) {
    }

    /**
     * @return array<string, mixed>|null
     */
    public function create(UserModel $user): array|null
    {
        $name = $this->values->text($user->name);
        $pageId = (int) $user->schemaAuthorPage;

        if (null === $name || $pageId < 1) {
            return null;
        }

        $page = $this->framework->getAdapter(PageModel::class)->findPublishedById($pageId);

        // Das pageTree-Feld erlaubt jede Seite. Eine Seite ohne eigene URL (Ordner,
        // Fehlerseiten, Root, Leserseite mit Pflicht-auto_item) ist eine
        // Fehlkonfiguration und führt zu Core-Verhalten statt zu einem 500er.
        if (null === $page || 'root' === $page->type || $page->requireItem || !$this->pageRegistry->isRoutable($page)) {
            return null;
        }

        try {
            $url = $this->urlGenerator->generate($page, [], UrlGeneratorInterface::ABSOLUTE_URL);
        } catch (ExceptionInterface) {
            return null;
        }

        return array_filter(
            [
                '@type' => 'Person',
                '@id' => $this->ids->authorPerson($url),
                'name' => $name,
                'url' => $url,
                'jobTitle' => $this->values->text($user->schemaAuthorJobTitle),
                'sameAs' => $this->values->urls($user->schemaAuthorSameAs) ?: null,
            ],
            static fn (mixed $value): bool => null !== $value,
        );
    }
}
