<?php

declare(strict_types=1);

namespace Trassd\Contao\GroundingPages\SchemaEssentials\Website;

use Contao\PageModel;
use Trassd\Contao\GroundingPages\SchemaEssentials\Schema\BaseUrlResolver;
use Trassd\Contao\GroundingPages\SchemaEssentials\Schema\SchemaIdFactory;
use Trassd\Contao\GroundingPages\SchemaEssentials\Schema\SchemaValueNormalizer;

class WebsiteSchemaBuilder
{
    public function __construct(
        private readonly SchemaIdFactory $ids,
        private readonly BaseUrlResolver $baseUrlResolver,
        private readonly SchemaValueNormalizer $values,
        private readonly LogoResolver $logoResolver,
    ) {
    }

    /**
     * @return array<string, array<string, mixed>> Graph-Identifier => JSON-LD
     */
    public function build(PageModel $root): array
    {
        $siteName = $this->values->text($root->schemaSiteName) ?? $this->values->text($root->title);

        if (null === $siteName) {
            return [];
        }

        $baseUrl = $this->baseUrlResolver->resolve($root);
        $type = PublisherType::fromRoot($root);
        $publisherId = $this->ids->publisher($root);

        $website = [
            '@type' => 'WebSite',
            '@id' => $this->ids->website($root),
            'name' => $siteName,
            'alternateName' => $this->values->text($root->schemaSiteAlternateName),
            'url' => $baseUrl,
            'inLanguage' => $this->values->text($root->language),
            'publisher' => ['@id' => $publisherId],
        ];

        $publisher = [
            '@type' => $type->schemaType(),
            '@id' => $publisherId,
            'name' => $this->values->text($root->schemaPublisherName) ?? $siteName,
            'url' => $baseUrl,
            'logo' => PublisherType::Organization === $type ? $this->logoResolver->resolve($root->schemaPublisherLogo, $baseUrl) : null,
            'sameAs' => $this->values->urls($root->schemaPublisherSameAs) ?: null,
        ];

        return [
            SchemaIdFactory::WEBSITE_IDENTIFIER => $this->withoutNulls($website),
            SchemaIdFactory::PUBLISHER_IDENTIFIER => $this->withoutNulls($publisher),
        ];
    }

    /**
     * @param array<string, mixed> $node
     *
     * @return array<string, mixed>
     */
    private function withoutNulls(array $node): array
    {
        return array_filter($node, static fn (mixed $value): bool => null !== $value);
    }
}
