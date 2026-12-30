<?php

declare(strict_types=1);

namespace Trassd\Contao\GroundingPages\SchemaEssentials\Breadcrumb;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * Findet zum auto_item einer Leserseite den Titel des Beitrags. Gesucht wird
 * über die Archive, deren Weiterleitungsseite (jumpTo) die Leserseite ist.
 */
#[AutoconfigureTag(self::TAG)]
interface ReaderItemResolverInterface
{
    public const TAG = 'trassd_grounding_pages.reader_item_resolver';

    public function resolveTitle(int $readerPageId, string $autoItem): string|null;
}
