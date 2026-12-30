<?php

declare(strict_types=1);

namespace Trassd\Contao\GroundingPages\SchemaEssentials\Schema;

use Contao\PageModel;
use Trassd\Contao\GroundingPages\SchemaEssentials\Website\PublisherType;

/**
 * Erzeugt alle @id-Werte und Graph-Identifier des Bundles an einer Stelle.
 * Öffentlicher Service, damit andere Bundles auf dieselbe Organisation
 * verweisen können.
 */
class SchemaIdFactory
{
    public const WEBSITE_IDENTIFIER = '#/schema/website';

    public const PUBLISHER_IDENTIFIER = '#/schema/publisher';

    public function __construct(private readonly BaseUrlResolver $baseUrlResolver)
    {
    }

    public function website(PageModel $root): string
    {
        return $this->baseUrlResolver->resolve($root).'#website';
    }

    public function publisher(PageModel $root): string
    {
        return $this->baseUrlResolver->resolve($root).'#'.PublisherType::fromRoot($root)->value;
    }

    public function authorPerson(string $authorPageUrl): string
    {
        return $authorPageUrl.'#person';
    }

    public function profileIdentifier(int $userId): string
    {
        return '#/schema/profile/'.$userId;
    }
}
