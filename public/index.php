<?php
declare(strict_types=1);
// Ingang van de publieke website. De pagina komt uit ?p=..., bv. index.php?p=speelgoed
// Het beheer staat in de map beheer/.

const ROOT_REL = '';
const SITE = true;
require dirname(__DIR__) . '/app/bootstrap.php';
require dirname(__DIR__) . '/app/site.php';

dispatch([
    'speelgoed' => 'site_toys',
], 'speelgoed');
