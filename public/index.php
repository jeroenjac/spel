<?php
declare(strict_types=1);
// Ingang van de publieke website. De pagina komt uit ?p=..., bv. index.php?p=speelgoed
// Het beheer staat in de map beheer/.

const ROOT_REL = '';
const SITE = true;
require dirname(__DIR__) . '/app/bootstrap.php';
require dirname(__DIR__) . '/app/pages.php';   // voor opening_days_between()
require dirname(__DIR__) . '/app/site.php';

dispatch([
    'home' => 'site_home',
    'agenda' => 'site_agenda',
    'hoe-werkt-het' => 'site_how',
    'speelgoed' => 'site_toys',
    'nieuws' => 'site_news',
    'vrijwilligers' => 'site_volunteers',
    'contact' => 'site_contact',
], 'home');
