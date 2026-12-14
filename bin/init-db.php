<?php
// Maak de database-tabellen aan (via SSH of lokaal):  php bin/init-db.php [--demo]
// LET OP: wist bestaande gegevens. Zonder SSH kun je database/schema.sql importeren via phpMyAdmin.
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit("Alleen vanaf de commandline te gebruiken.\n");
}
require dirname(__DIR__) . '/app/bootstrap.php';

create_schema();
$demo = in_array('--demo', $argv, true);
if ($demo) {
    seed_demo();
}
echo 'Database aangemaakt' . ($demo ? ' met voorbeelddata.' : '.') . PHP_EOL;
