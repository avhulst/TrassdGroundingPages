<?php

declare(strict_types=1);

namespace Trassd\Contao\GroundingPages\SchemaEssentials\Schema;

use Contao\CoreBundle\String\HtmlDecoder;
use Contao\StringUtil;

/**
 * Wandelt DCA-Werte in Markup-taugliche Werte: Text ohne Entities, URL-Listen
 * ohne Leerzeilen.
 */
class SchemaValueNormalizer
{
    public function __construct(private readonly HtmlDecoder $htmlDecoder)
    {
    }

    public function text(mixed $value): string|null
    {
        if (!\is_string($value)) {
            return null;
        }

        $text = trim($this->htmlDecoder->inputEncodedToPlainText($value));

        return '' === $text ? null : $text;
    }

    /**
     * @return list<string>
     */
    public function urls(mixed $value): array
    {
        $urls = array_map(
            static fn (mixed $url): string => \is_string($url) ? trim($url) : '',
            StringUtil::deserialize($value, true),
        );

        return array_values(array_filter($urls, static fn (string $url): bool => '' !== $url));
    }
}
