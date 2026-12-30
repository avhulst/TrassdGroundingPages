<?php

declare(strict_types=1);

$GLOBALS['TL_LANG']['tl_page']['schema_legend'] = 'Structured data';
$GLOBALS['TL_LANG']['tl_page']['schemaEnable'] = ['Output structured data for the website', 'Outputs WebSite and Organization or Person as JSON-LD on the start page. Everything entered here must also be visible on the website.'];
$GLOBALS['TL_LANG']['tl_page']['schemaSiteName'] = ['Site name', 'Used as the site name in Google Search. Empty: title of the root page.'];
$GLOBALS['TL_LANG']['tl_page']['schemaSiteAlternateName'] = ['Alternate name', 'Short form or acronym of the site name (optional).'];
$GLOBALS['TL_LANG']['tl_page']['schemaPublisherType'] = ['Publisher', 'Organization or individual person.'];
$GLOBALS['TL_LANG']['tl_page']['schemaPublisherTypes'] = ['organization' => 'Organization', 'person' => 'Person'];
$GLOBALS['TL_LANG']['tl_page']['schemaPublisherName'] = ['Publisher name', 'Empty: site name.'];
$GLOBALS['TL_LANG']['tl_page']['schemaPublisherLogo'] = ['Logo', 'Logo of the organization (only for type “Organization”), at least 112 × 112 pixels. The file must be in a public folder, otherwise no logo is output.'];
$GLOBALS['TL_LANG']['tl_page']['schemaPublisherSameAs'] = ['Profiles', 'Absolute URLs of official profiles (e.g. LinkedIn, Mastodon, Wikipedia).'];
