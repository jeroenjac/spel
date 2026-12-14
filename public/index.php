<?php
declare(strict_types=1);
// Enige ingang van de app. De pagina komt uit ?p=..., bv. index.php?p=toys

require dirname(__DIR__) . '/app/bootstrap.php';
require dirname(__DIR__) . '/app/pages.php';

session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);
session_name('speelotheek');
session_start();

$routes = [
    'login', 'logout', 'dashboard',
    'toys', 'toy', 'toy_new', 'toy_edit',
    'members', 'member', 'member_new', 'member_edit',
    'loans', 'loan_create', 'loan_return', 'loan_extend',
];
$page = (string)($_GET['p'] ?? 'dashboard');
if (!in_array($page, $routes, true)) {
    not_found();
}

$loginRequired = config()['password'] !== '';
if ($loginRequired && empty($_SESSION['logged_in']) && $page !== 'login') {
    redirect(url('login'));
}

('page_' . $page)();
