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
    $public = defined('SITE') && SITE;
    render($public ? 'site/not_found' : 'not_found', [], 'Niet gevonden', $public ? 'site/layout' : 'layout');
    exit;
}

/** Toon een view binnen een layout (standaard die van het beheer; de website gebruikt site/layout). */
function render(string $view, array $vars = [], string $title = '', string $layout = 'layout'): void
{
    extract($vars);
    ob_start();
    require __DIR__ . "/views/$view.php";
    $content = ob_get_clean();
    require __DIR__ . "/views/$layout.php";
}

/** Pad naar een bestand in public/, vanaf de huidige pagina (de website of /beheer/). */
function asset(string $path): string
{
    return (defined('ROOT_REL') ? ROOT_REL : '') . $path;
}

function upload_url(string $dir, ?string $file): ?string
{
    return $file ? asset("uploads/$dir/" . rawurlencode($file)) : null;
}

function upload_dir(string $dir): string
{
    return (config()['uploads_path'] ?? dirname(__DIR__) . '/public/uploads') . "/$dir";
}

/**
 * Sla een geüploade foto op (verkleind tot max. 800 px), geeft de bestandsnaam terug.
 * Null als er geen foto is gekozen. Gooit een RuntimeException bij een ongeldig bestand.
 */
function save_uploaded_image(string $field, string $dir, string $prefix): ?string
{
    $file = $_FILES[$field] ?? null;
    if (!$file || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Uploaden van de foto is mislukt (te groot?).');
    }
    return store_image((string)file_get_contents($file['tmp_name']), $dir, $prefix);
}

/** Bewaar afbeelding-bytes als (verkleinde) JPEG/PNG/WebP in public/uploads/$dir. */
function store_image(string $bytes, string $dir, string $prefix, int $maxSize = 800): string
{
    $info = @getimagesizefromstring($bytes);
    $types = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
    if (!$info || !isset($types[$info[2]])) {
        throw new RuntimeException('Alleen JPG-, PNG- of WebP-foto\'s zijn toegestaan.');
    }
    $ext = $types[$info[2]];
    $slug = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($prefix)), '-') ?: 'foto';
    $name = $slug . '-' . bin2hex(random_bytes(3)) . '.' . $ext;
    $path = upload_dir($dir) . '/' . $name;
    if (!is_dir(dirname($path))) {
        mkdir(dirname($path), 0775, true);
    }

    [$w, $h] = $info;
    if (function_exists('imagecreatefromstring') && max($w, $h) > $maxSize && ($img = @imagecreatefromstring($bytes))) {
        $scale = $maxSize / max($w, $h);
        $small = imagescale($img, (int)round($w * $scale), (int)round($h * $scale));
        imagealphablending($small, false);
        imagesavealpha($small, true);
        $ok = match ($ext) {
            'jpg' => imagejpeg($small, $path, 82),
            'png' => imagepng($small, $path, 8),
            'webp' => imagewebp($small, $path, 82),
        };
        if ($ok) {
            return $name;
        }
    }
    file_put_contents($path, $bytes);
    return $name;
}

function delete_upload(string $dir, ?string $file): void
{
    if ($file && basename($file) === $file && is_file(upload_dir($dir) . "/$file")) {
        unlink(upload_dir($dir) . "/$file");
    }
}

/** Tekst veilig tonen met alinea's en klikbare links. */
function rich_text(?string $text): string
{
    $html = e(trim((string)$text));
    $html = preg_replace('~https?://[^\s<]+~', '<a href="$0" target="_blank" rel="noopener">$0</a>', $html);
    $paragraphs = preg_split('/\n\s*\n/', $html);
    return implode('', array_map(fn($p) => '<p>' . nl2br(trim($p)) . '</p>', array_filter($paragraphs, fn($p) => trim($p) !== '')));
}

function excerpt(string $text, int $length = 160): string
{
    $text = trim(preg_replace('/\s+/', ' ', $text));
    return mb_strlen($text) > $length ? rtrim(mb_substr($text, 0, $length)) . '…' : $text;
}

/** Datum voluit, bv. "zaterdag 19 december 2026". */
function datum_lang(string $date, bool $weekday = true): string
{
    $days = ['zondag', 'maandag', 'dinsdag', 'woensdag', 'donderdag', 'vrijdag', 'zaterdag'];
    $months = ['januari', 'februari', 'maart', 'april', 'mei', 'juni', 'juli', 'augustus', 'september', 'oktober', 'november', 'december'];
    $d = new DateTimeImmutable($date);
    return ($weekday ? $days[(int)$d->format('w')] . ' ' : '') . $d->format('j') . ' ' . $months[(int)$d->format('n') - 1] . ' ' . $d->format('Y');
}

/** Roep page_<naam>() of site_<naam>() aan voor ?p=..., of geef 404. */
function dispatch(array $routes, string $default): void
{
    $page = (string)($_GET['p'] ?? $default);
    if (!isset($routes[$page])) {
        not_found();
    }
    $routes[$page]();
}
