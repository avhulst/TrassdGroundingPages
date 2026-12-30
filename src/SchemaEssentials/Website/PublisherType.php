<?php

declare(strict_types=1);

namespace Trassd\Contao\GroundingPages\SchemaEssentials\Website;

use Contao\PageModel;

enum PublisherType: string
{
    case Organization = 'organization';
    case Person = 'person';

    public static function fromRoot(PageModel $root): self
    {
        return self::tryFrom((string) $root->schemaPublisherType) ?? self::Organization;
    }

    public function schemaType(): string
    {
        return match ($this) {
            self::Organization => 'Organization',
            self::Person => 'Person',
        };
    }
}
