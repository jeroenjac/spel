<?php
declare(strict_types=1);

const TOY_STATUSES = ['actief' => 'Actief', 'reparatie' => 'In reparatie', 'afgevoerd' => 'Afgevoerd'];

/** HTML-escapen: gebruik dit voor álles wat je in een pagina zet. */
function e($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function url(string $page, array $params = []): string
{
    return ($_SERVER['SCRIPT_NAME'] ?? '/index.php') . '?' . http_build_query(['p' => $page] + $params);
}

function redirect(string $location): void
{
    header('Location: ' . $location);
    exit;
}

/** Terug naar de pagina waar het formulier vandaan kwam (veld "next"), anders naar $fallback. */
function redirect_back(string $fallback): void
{
    $next = $_POST['next'] ?? '';
    if (is_string($next) && str_starts_with($next, 'p=')) {
        redirect(($_SERVER['SCRIPT_NAME'] ?? '/index.php') . '?' . $next);
    }
    redirect($fallback);
}

/** Query-string van de huidige pagina, voor het "next"-veld in formulieren. */
function current_page(): string
{
    return $_SERVER['QUERY_STRING'] ?? 'p=dashboard';
}

function flash(string $message, string $type = 'success'): void
{
    $_SESSION['flash'][] = [$type, $message];
}

function take_flashes(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function check_csrf(): void
{
    if (!hash_equals(csrf_token(), (string)($_POST['csrf'] ?? ''))) {
        http_response_code(400);
        exit('Formulier verlopen. Ga terug en probeer het opnieuw.');
    }
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function post(string $key): string
{
    return trim((string)($_POST[$key] ?? ''));
}

function post_or_null(string $key): ?string
{
    $v = post($key);
    return $v === '' ? null : $v;
}

function today(): string
{
    return date('Y-m-d');
}

function add_days(string $date, int $days): string
{
    return (new DateTimeImmutable($date))->modify("$days days")->format('Y-m-d');
}

function datum(?string $date): string
{
    return $date ? (new DateTimeImmutable($date))->format('d-m-Y') : '';
}

function not_found(): void
{
    http_response_code(404);
    render('not_found', [], 'Niet gevonden');
    exit;
}

/** Toon een view binnen de layout. */
function render(string $view, array $vars = [], string $title = ''): void
{
    extract($vars);
    ob_start();
    require __DIR__ . "/views/$view.php";
    $content = ob_get_clean();
    require __DIR__ . '/views/layout.php';
}
