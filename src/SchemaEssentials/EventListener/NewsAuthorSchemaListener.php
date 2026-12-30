<?php

declare(strict_types=1);

namespace Trassd\Contao\GroundingPages\SchemaEssentials\EventListener;

use Contao\CoreBundle\DependencyInjection\Attribute\AsHook;
use Contao\Template;
use Contao\UserModel;
use Trassd\Contao\GroundingPages\SchemaEssentials\Author\AuthorPersonFactory;

/**
 * ModuleNews setzt die Closure getSchemaOrgData erst nach dem Hook parseArticles.
 * parseTemplate läuft danach in Template::parse(), vor dem Rendern – hier
 * lässt sie sich umhüllen. Das gilt für Leser, Listen und von den Originalen
 * abgeleitete Kunden-Templates.
 */
#[AsHook('parseTemplate')]
class NewsAuthorSchemaListener
{
    public function __construct(private readonly AuthorPersonFactory $personFactory)
    {
    }

    public function __invoke(Template $template): void
    {
        if (!str_starts_with($template->getName(), 'news_')) {
            return;
        }

        // Template::__get() ruft gespeicherte Closures auf und liefert deren Ergebnis;
        // getData() liefert die Rohwerte.
        $data = $template->getData();
        $original = $data['getSchemaOrgData'] ?? null;
        $author = $data['authorModel'] ?? null;

        if (!$original instanceof \Closure || !$author instanceof UserModel) {
            return;
        }

        $person = $this->personFactory->create($author);

        if (null === $person) {
            return;
        }

        $template->getSchemaOrgData = static fn (): array => array_replace($original(), ['author' => $person]);
        $template->authorProfile = [
            'name' => $person['name'],
            'url' => $person['url'],
            'jobTitle' => $person['jobTitle'] ?? null,
        ];
    }
}
