<?php
declare(strict_types=1);

date_default_timezone_set('Europe/Amsterdam');

require __DIR__ . '/db.php';
require __DIR__ . '/helpers.php';
require __DIR__ . '/view_helpers.php';

function config(): array
{
    static $config;
    if ($config === null) {
        $file = getenv('SPEELOTHEEK_CONFIG') ?: dirname(__DIR__) . '/config.php';
        if (!is_file($file)) {
            http_response_code(500);
            exit('config.php ontbreekt: kopieer config.example.php naar config.php en vul hem in.');
        }
        $config = require $file;
        $config += [
            'password' => '', 'loan_days' => 21, 'db_user' => null, 'db_pass' => null,
            'site_name' => 'Speel-o-theek Maarn-Maarsbergen', 'tagline' => 'Kom op zaterdagochtend speelgoed lenen!',
            'email' => 'speelotheekmm@gmail.com', 'opening_day' => 6, 'opening_hours' => '10:00 – 11:30',
            'facebook' => '', 'instagram' => '',
        ];
    }
    return $config;
}
