<?php
declare(strict_types=1);
// Ingang van het beheergedeelte (alleen voor beheerders). De pagina komt uit ?p=..., bv. ?p=toys

const ROOT_REL = '../';   // pad van deze map naar public/
require dirname(__DIR__, 2) . '/app/bootstrap.php';
require dirname(__DIR__, 2) . '/app/pages.php';

session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);
session_name('speelotheek');
session_start();

$routes = [];
foreach ([
    'login', 'logout', 'dashboard',
    'toys', 'toy', 'toy_new', 'toy_edit',
    'members', 'member', 'member_new', 'member_edit',
    'loans', 'loan_create', 'loan_return', 'loan_extend',
    'news', 'news_new', 'news_edit', 'news_delete',
    'events', 'event_create', 'event_delete',
    'stats',
] as $name) {
    $routes[$name] = 'page_' . $name;
}

$page = (string)($_GET['p'] ?? 'dashboard');
if (config()['password'] !== '' && empty($_SESSION['logged_in']) && $page !== 'login') {
    redirect(url('login'));
}
dispatch($routes, 'dashboard');
