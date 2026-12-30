<?php

declare(strict_types=1);

$GLOBALS['TL_LANG']['tl_page']['schema_legend'] = 'Strukturierte Daten';
$GLOBALS['TL_LANG']['tl_page']['schemaEnable'] = ['Strukturierte Daten für die Website ausgeben', 'Gibt auf der Startseite WebSite und Organization bzw. Person als JSON-LD aus. Alle Angaben müssen so auch sichtbar auf der Website stehen.'];
$GLOBALS['TL_LANG']['tl_page']['schemaSiteName'] = ['Name der Website', 'Wird in der Google-Suche als Website-Name verwendet. Leer: Titel des Startpunkts.'];
$GLOBALS['TL_LANG']['tl_page']['schemaSiteAlternateName'] = ['Alternativer Name', 'Kurzform oder Akronym des Website-Namens (optional).'];
$GLOBALS['TL_LANG']['tl_page']['schemaPublisherType'] = ['Betreiber', 'Organisation oder Einzelperson.'];
$GLOBALS['TL_LANG']['tl_page']['schemaPublisherTypes'] = ['organization' => 'Organisation', 'person' => 'Person'];
$GLOBALS['TL_LANG']['tl_page']['schemaPublisherName'] = ['Name des Betreibers', 'Leer: Name der Website.'];
$GLOBALS['TL_LANG']['tl_page']['schemaPublisherLogo'] = ['Logo', 'Logo der Organisation (nur bei Typ „Organisation“), mindestens 112 × 112 Pixel. Die Datei muss in einem öffentlichen Ordner liegen, sonst wird kein Logo ausgegeben.'];
$GLOBALS['TL_LANG']['tl_page']['schemaPublisherSameAs'] = ['Profile', 'Absolute URLs offizieller Profile (z. B. LinkedIn, Mastodon, Wikipedia).'];
