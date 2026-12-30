<?php

declare(strict_types=1);

namespace Trassd\Contao\GroundingPages\Tests\SchemaEssentials\Schema;

use Contao\CoreBundle\String\HtmlDecoder;
use Contao\TestCase\ContaoTestCase;
use Trassd\Contao\GroundingPages\SchemaEssentials\Schema\SchemaValueNormalizer;

class SchemaValueNormalizerTest extends ContaoTestCase
{
    public function testTextDecodesInputEncodedValues(): void
    {
        $this->assertSame('Müller & Söhne', $this->normalizer()->text('Müller &amp; Söhne'));
    }

    public function testTextReturnsNullForEmptyValues(): void
    {
        $this->assertNull($this->normalizer()->text(''));
        $this->assertNull($this->normalizer()->text('   '));
        $this->assertNull($this->normalizer()->text(null));
    }

    public function testUrlsDeserializesAndDropsEmptyRows(): void
    {
        $value = serialize(['https://example.org/a', '', '  ', 'https://example.org/b']);

        $this->assertSame(['https://example.org/a', 'https://example.org/b'], $this->normalizer()->urls($value));
        $this->assertSame([], $this->normalizer()->urls(null));
    }

    private function normalizer(): SchemaValueNormalizer
    {
        $decoder = $this->createStub(HtmlDecoder::class);
        $decoder
            ->method('inputEncodedToPlainText')
            ->willReturnCallback(
                static fn (string $value): string => html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8'),
            )
        ;

        return new SchemaValueNormalizer($decoder);
    }
}
