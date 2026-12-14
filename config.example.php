<?php
// Kopieer dit bestand naar config.php en vul je eigen gegevens in.
// config.php staat buiten de webmap (public/) en komt niet in Git.
return [
    // Database. Bij Cloud86 maak je in Plesk een database aan (Databases → Database toevoegen);
    // daar zie je ook de databasenaam, gebruiker en het wachtwoord.
    'db_dsn'  => 'mysql:host=localhost;dbname=speelotheek;charset=utf8mb4',
    'db_user' => 'speelotheek',
    'db_pass' => 'wachtwoord-hier',

    // Lokaal testen zonder MySQL kan ook met SQLite:
    // 'db_dsn' => 'sqlite:' . __DIR__ . '/database/speelotheek.sqlite',

    // Gedeeld wachtwoord voor beheerders. Leeg laten = geen login (alleen lokaal doen!).
    'password' => 'kies-een-goed-wachtwoord',

    // Uitleentermijn in dagen.
    'loan_days' => 21,

    // Website
    'site_name'     => 'Speel-o-theek Maarn-Maarsbergen',
    'tagline'       => 'Kom op zaterdagochtend speelgoed lenen!',
    'email'         => 'speelotheekmm@gmail.com',
    'opening_day'   => 6,                  // 1 = maandag … 6 = zaterdag, 7 = zondag
    'opening_hours' => '10:00 – 11:30',
    'facebook'      => 'https://facebook.com/speelotheekmm',
    'instagram'     => 'https://instagram.com/speelotheek_mm',
];
