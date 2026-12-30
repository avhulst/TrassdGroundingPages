<?php

declare(strict_types=1);

namespace Trassd\Contao\GroundingPages\Tests\SchemaEssentials\Dca;

use Contao\System;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;

class TlPageDcaTest extends TestCase
{
    private const array FIELDS = [
        'schemaEnable', 'schemaSiteName', 'schemaSiteAlternateName', 'schemaPublisherType',
        'schemaPublisherName', 'schemaPublisherLogo', 'schemaPublisherSameAs',
    ];

    protected function tearDown(): void
    {
        unset($GLOBALS['TL_DCA']['tl_page']);
    }

    public function testFieldsAlwaysHaveSqlDefinitions(): void
    {
        foreach ([true, false] as $enabled) {
            $dca = $this->loadDca($enabled);

            foreach (self::FIELDS as $field) {
                $this->assertArrayHasKey('sql', $dca['fields'][$field], $field);
            }
        }
    }

    public function testEnabledFeatureAddsLegendAndSubpalettesToRootPalettes(): void
    {
        $dca = $this->loadDca(true);

        foreach (['root', 'rootfallback'] as $palette) {
            $this->assertStringContainsString('{schema_legend},schemaEnable', $dca['palettes'][$palette]);
        }

        $this->assertContains('schemaEnable', $dca['palettes']['__selector__']);
        $this->assertSame(
            'schemaSiteName,schemaSiteAlternateName,schemaPublisherType,schemaPublisherName,schemaPublisherLogo,schemaPublisherSameAs',
            $dca['subpalettes']['schemaEnable'],
        );
    }

    /**
     * DC_Table::edit() rendert verschachtelte Subpaletten per AJAX als komplettes
     * Formular, das Backend zeigt den Einstellungsbereich dann doppelt.
     */
    public function testSubpalettesContainNoSelectorFields(): void
    {
        $dca = $this->loadDca(true);

        foreach ($dca['subpalettes'] as $name => $subpalette) {
            foreach (explode(',', $subpalette) as $field) {
                $this->assertNotContains($field, $dca['palettes']['__selector__'], \sprintf('Subpalette "%s" enthält den Selector "%s".', $name, $field));
            }
        }
    }

    public function testDisabledFeatureLeavesPalettesUntouched(): void
    {
        $dca = $this->loadDca(false);

        $this->assertStringNotContainsString('schema_legend', $dca['palettes']['root']);
        $this->assertNotContains('schemaEnable', $dca['palettes']['__selector__']);
    }

    public function testColumnTypesFollowContaoConventions(): void
    {
        $fields = $this->loadDca(true)['fields'];

        $this->assertSame(['type' => 'boolean', 'default' => false], $fields['schemaEnable']['sql']);
        $this->assertSame('binary(16) NULL', $fields['schemaPublisherLogo']['sql']);
        $this->assertSame(['type' => 'blob', 'notnull' => false], $fields['schemaPublisherSameAs']['sql']);
        $this->assertSame(['organization', 'person'], $fields['schemaPublisherType']['options']);
        $this->assertSame('url', $fields['schemaPublisherSameAs']['eval']['rgxp']);
    }

    /**
     * @return array<string, mixed>
     */
    private function loadDca(bool $enabled): array
    {
        $container = new ContainerBuilder();
        $container->setParameter('trassd_grounding_pages.website.enabled', $enabled);
        System::setContainer($container);

        // Ausschnitt der Kernpaletten aus Contao 5.7, an die das Bundle anhängt.
        $GLOBALS['TL_DCA']['tl_page'] = [
            'palettes' => [
                '__selector__' => ['type'],
                'root' => '{title_legend},title,type;{global_legend:collapsed},adminEmail;{publish_legend},published',
                'rootfallback' => '{title_legend},title,type;{global_legend:collapsed},adminEmail;{publish_legend},published',
            ],
            'subpalettes' => [],
            'fields' => [],
        ];

        include __DIR__.'/../../../contao/dca/tl_page.php';

        return $GLOBALS['TL_DCA']['tl_page'];
    }
}
