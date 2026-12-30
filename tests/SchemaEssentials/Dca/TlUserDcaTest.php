<?php

declare(strict_types=1);

namespace Trassd\Contao\GroundingPages\Tests\SchemaEssentials\Dca;

use Contao\System;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;

class TlUserDcaTest extends TestCase
{
    private const array ADMIN_PALETTES = ['admin', 'default', 'group', 'extend', 'custom'];

    protected function tearDown(): void
    {
        unset($GLOBALS['TL_DCA']['tl_user']);
    }

    public function testFieldsAlwaysHaveSqlDefinitions(): void
    {
        foreach ([true, false] as $enabled) {
            $fields = $this->loadDca($enabled)['fields'];

            $this->assertSame(['type' => 'integer', 'unsigned' => true, 'default' => 0], $fields['schemaAuthorPage']['sql']);
            $this->assertSame(['type' => 'string', 'length' => 255, 'default' => ''], $fields['schemaAuthorJobTitle']['sql']);
            $this->assertSame(['type' => 'blob', 'notnull' => false], $fields['schemaAuthorSameAs']['sql']);
        }
    }

    public function testAdminPalettesGetAllFieldsAndLoginPaletteOnlySelfServiceFields(): void
    {
        $palettes = $this->loadDca(true)['palettes'];

        foreach (self::ADMIN_PALETTES as $palette) {
            $this->assertStringContainsString('{schema_author_legend},schemaAuthorPage,schemaAuthorJobTitle,schemaAuthorSameAs', $palettes[$palette], $palette);
        }

        $this->assertStringContainsString('{schema_author_legend},schemaAuthorJobTitle,schemaAuthorSameAs', $palettes['login']);
        $this->assertStringNotContainsString('schemaAuthorPage', $palettes['login']);
    }

    public function testDisabledFeatureLeavesPalettesUntouched(): void
    {
        $palettes = $this->loadDca(false)['palettes'];

        foreach ([...self::ADMIN_PALETTES, 'login'] as $palette) {
            $this->assertStringNotContainsString('schema_author_legend', $palettes[$palette]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function loadDca(bool $enabled): array
    {
        $container = new ContainerBuilder();
        $container->setParameter('trassd_grounding_pages.author.enabled', $enabled);
        System::setContainer($container);

        $palette = '{name_legend},username,name,email;{account_legend},disable,start,stop';
        $GLOBALS['TL_DCA']['tl_user'] = [
            'palettes' => array_fill_keys([...self::ADMIN_PALETTES, 'login'], $palette),
            'fields' => [],
        ];

        include __DIR__.'/../../../contao/dca/tl_user.php';

        return $GLOBALS['TL_DCA']['tl_user'];
    }
}
