<?php

declare(strict_types=1);

use Contao\CoreBundle\DataContainer\PaletteManipulator;
use Contao\System;

/*
 * Website-Basis: WebSite + Organization/Person am Startpunkt. Die Felder sind immer definiert,
 * damit das Datenbankschema stabil bleibt; nur die Paletten hängen am Schalter.
 */
$GLOBALS['TL_DCA']['tl_page']['fields']['schemaEnable'] = [
    'exclude' => true,
    'inputType' => 'checkbox',
    'eval' => ['submitOnChange' => true, 'tl_class' => 'clr'],
    'sql' => ['type' => 'boolean', 'default' => false],
];

$GLOBALS['TL_DCA']['tl_page']['fields']['schemaSiteName'] = [
    'exclude' => true,
    'inputType' => 'text',
    'eval' => ['maxlength' => 255, 'tl_class' => 'w50'],
    'sql' => ['type' => 'string', 'length' => 255, 'default' => ''],
];

$GLOBALS['TL_DCA']['tl_page']['fields']['schemaSiteAlternateName'] = [
    'exclude' => true,
    'inputType' => 'text',
    'eval' => ['maxlength' => 255, 'tl_class' => 'w50'],
    'sql' => ['type' => 'string', 'length' => 255, 'default' => ''],
];

$GLOBALS['TL_DCA']['tl_page']['fields']['schemaPublisherType'] = [
    'exclude' => true,
    'inputType' => 'select',
    'options' => ['organization', 'person'],
    'reference' => &$GLOBALS['TL_LANG']['tl_page']['schemaPublisherTypes'],
    'eval' => ['tl_class' => 'w50 clr'],
    'sql' => ['type' => 'string', 'length' => 16, 'default' => 'organization'],
];

$GLOBALS['TL_DCA']['tl_page']['fields']['schemaPublisherName'] = [
    'exclude' => true,
    'inputType' => 'text',
    'eval' => ['maxlength' => 255, 'tl_class' => 'w50'],
    'sql' => ['type' => 'string', 'length' => 255, 'default' => ''],
];

$GLOBALS['TL_DCA']['tl_page']['fields']['schemaPublisherLogo'] = [
    'exclude' => true,
    'inputType' => 'fileTree',
    'eval' => ['fieldType' => 'radio', 'filesOnly' => true, 'extensions' => 'jpg,jpeg,png,gif,webp,avif,svg', 'tl_class' => 'clr'],
    'sql' => 'binary(16) NULL',
];

$GLOBALS['TL_DCA']['tl_page']['fields']['schemaPublisherSameAs'] = [
    'exclude' => true,
    'inputType' => 'listWizard',
    'eval' => ['rgxp' => 'url', 'decodeEntities' => true, 'tl_class' => 'clr'],
    'sql' => ['type' => 'blob', 'notnull' => false],
];

if (!System::getContainer()->getParameter('trassd_grounding_pages.website.enabled')) {
    return;
}

$GLOBALS['TL_DCA']['tl_page']['palettes']['__selector__'][] = 'schemaEnable';

// Keine verschachtelten Subpaletten: DC_Table::edit() rendert sie per AJAX als komplettes Formular.
$GLOBALS['TL_DCA']['tl_page']['subpalettes']['schemaEnable'] = 'schemaSiteName,schemaSiteAlternateName,schemaPublisherType,schemaPublisherName,schemaPublisherLogo,schemaPublisherSameAs';

PaletteManipulator::create()
    ->addLegend('schema_legend', 'global_legend', PaletteManipulator::POSITION_BEFORE)
    ->addField('schemaEnable', 'schema_legend', PaletteManipulator::POSITION_APPEND)
    ->applyToPalette('root', 'tl_page')
    ->applyToPalette('rootfallback', 'tl_page')
;
