<?php

declare(strict_types=1);

use Contao\CoreBundle\DataContainer\PaletteManipulator;
use Contao\System;

/*
 * News-Autoren: Autorenseite (nur Admins) sowie Berufsbezeichnung und Profile (auch der Autor
 * selbst unter "Persönliche Daten"). Die E-Mail-Adresse gelangt nie ins Markup.
 */
$GLOBALS['TL_DCA']['tl_user']['fields']['schemaAuthorPage'] = [
    'exclude' => true,
    'inputType' => 'pageTree',
    'eval' => ['fieldType' => 'radio', 'tl_class' => 'clr'],
    'sql' => ['type' => 'integer', 'unsigned' => true, 'default' => 0],
    'relation' => ['type' => 'hasOne', 'load' => 'lazy', 'table' => 'tl_page'],
];

$GLOBALS['TL_DCA']['tl_user']['fields']['schemaAuthorJobTitle'] = [
    'exclude' => true,
    'inputType' => 'text',
    'eval' => ['maxlength' => 255, 'tl_class' => 'w50'],
    'sql' => ['type' => 'string', 'length' => 255, 'default' => ''],
];

$GLOBALS['TL_DCA']['tl_user']['fields']['schemaAuthorSameAs'] = [
    'exclude' => true,
    'inputType' => 'listWizard',
    'eval' => ['rgxp' => 'url', 'decodeEntities' => true, 'tl_class' => 'clr'],
    'sql' => ['type' => 'blob', 'notnull' => false],
];

if (!System::getContainer()->getParameter('trassd_grounding_pages.author.enabled')) {
    return;
}

PaletteManipulator::create()
    ->addLegend('schema_author_legend', 'name_legend', PaletteManipulator::POSITION_AFTER)
    ->addField(['schemaAuthorPage', 'schemaAuthorJobTitle', 'schemaAuthorSameAs'], 'schema_author_legend', PaletteManipulator::POSITION_APPEND)
    ->applyToPalette('admin', 'tl_user')
    ->applyToPalette('default', 'tl_user')
    ->applyToPalette('group', 'tl_user')
    ->applyToPalette('extend', 'tl_user')
    ->applyToPalette('custom', 'tl_user')
;

PaletteManipulator::create()
    ->addLegend('schema_author_legend', 'name_legend', PaletteManipulator::POSITION_AFTER)
    ->addField(['schemaAuthorJobTitle', 'schemaAuthorSameAs'], 'schema_author_legend', PaletteManipulator::POSITION_APPEND)
    ->applyToPalette('login', 'tl_user')
;
