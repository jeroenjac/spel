<?php
// Eenvoudige end-to-end tests: zet de database klaar en klikt door de app via HTTP.
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';

$base = getenv('BASE');
$cookies = [];
$failures = 0;

function request(string $method, string $path, array $form = []): array
{
    global $base, $cookies;
    $headers = ['Cookie: ' . http_build_query($cookies, '', '; ')];
    if ($method === 'POST') $headers[] = 'Content-Type: application/x-www-form-urlencoded';
    $ctx = stream_context_create(['http' => [
        'method' => $method, 'header' => implode("\r\n", $headers),
        'content' => http_build_query($form), 'follow_location' => 0, 'ignore_errors' => true,
    ]]);
    $body = file_get_contents($base . $path, false, $ctx);
    $status = (int)explode(' ', $http_response_header[0])[1];
    $location = null;
    foreach ($http_response_header as $h) {
        if (preg_match('/^Set-Cookie: ([^=]+)=([^;]*)/i', $h, $m)) $cookies[$m[1]] = urldecode($m[2]);
        if (preg_match('/^Location: (.*)$/i', $h, $m)) $location = trim($m[1]);
    }
    if ($location !== null) {  // redirect volgen
        return request('GET', $location);
    }
    return [$status, $body];
}

function get(string $path): string { return request('GET', $path)[1]; }

function post_form(string $path, array $form): string
{
    preg_match('/name="csrf" value="([^"]+)"/', get('/index.php?p=toy_new'), $m);
    return request('POST', $path, $form + ['csrf' => $m[1] ?? ''])[1];
}

function check(bool $ok, string $name): void
{
    global $failures;
    echo ($ok ? "  ✓ " : "  ✗ ") . $name . PHP_EOL;
    if (!$ok) $failures++;
}

function open_loan(int $toyId): ?array
{
    return q_one('SELECT * FROM loans WHERE toy_id = ? AND returned_on IS NULL', [$toyId]);
}

echo 'Database: ' . db()->getAttribute(PDO::ATTR_DRIVER_NAME) . PHP_EOL;
create_schema();
seed_demo();

// Alle pagina's laden zonder fouten
foreach (['dashboard', 'toys', 'toy&id=1', 'toy_new', 'toy_edit&id=1', 'members', 'member&id=1',
          'member_new', 'member_edit&id=1', 'loans', 'loan_return&id=1'] as $p) {
    [$status, $body] = request('GET', "/index.php?p=$p");
    check($status === 200 && !str_contains($body, 'Fatal error') && !str_contains($body, 'Warning'), "pagina $p laadt");
}
check(request('GET', '/index.php?p=bestaatniet')[0] === 404, 'onbekende pagina geeft 404');
check(request('GET', '/index.php?p=toy&id=999')[0] === 404, 'onbekend speelgoed geeft 404');

$html = get('/index.php?p=dashboard');
check(str_contains($html, 'Ganzenbord') && str_contains($html, 'te laat'), 'overzicht toont te laat');

// Speelgoed toevoegen, dubbele code
check(str_contains(post_form('/index.php?p=toy_new', ['code' => 'sp-100', 'name' => 'Memory']), 'Memory toegevoegd'), 'speelgoed toevoegen');
check(str_contains(post_form('/index.php?p=toy_new', ['code' => 'SP-100', 'name' => 'Nog een']), 'bestaat al'), 'dubbele code geweigerd');
check(str_contains(post_form('/index.php?p=toy_edit&id=2', ['code' => 'SP-002', 'name' => 'Dierenpuzzel', 'status' => 'actief']), 'Dierenpuzzel'), 'speelgoed bewerken');

// Zoeken en filteren
$html = get('/index.php?p=toys&q=puzzel');
check(str_contains($html, 'Dierenpuzzel') && !str_contains($html, 'Loopfiets'), 'zoeken');
$html = get('/index.php?p=toys&beschikbaar=1');
check(!str_contains($html, 'Houten treinset') && str_contains($html, 'Loopfiets'), 'filter beschikbaar');

// Uitlenen en terugbrengen
post_form('/index.php?p=loan_create', ['toy_id' => 5, 'member_id' => 3]);
$loan = open_loan(5);
check($loan !== null && $loan['due_on'] === add_days(today(), 21), 'uitlenen met termijn van 21 dagen');
check(str_contains(post_form('/index.php?p=loan_create', ['toy_id' => 5, 'member_id' => 1]), 'al uitgeleend'), 'dubbel uitlenen geweigerd');
post_form("/index.php?p=loan_return&id={$loan['id']}", ['complete' => '1']);
check(open_loan(5) === null, 'terugbrengen');
post_form('/index.php?p=loan_create', ['toy_id' => 5, 'member_id' => 1]);
check(open_loan(5) !== null, 'na terugbrengen opnieuw uit te lenen');

// Incompleet terugbrengen
$loan = open_loan(1);
check(str_contains(post_form("/index.php?p=loan_return&id={$loan['id']}", ['complete' => '0']), 'Beschrijf wat er ontbreekt'), 'incompleet vereist opmerking');
check(open_loan(1) !== null, 'zonder opmerking niet teruggebracht');
post_form("/index.php?p=loan_return&id={$loan['id']}", ['complete' => '0', 'return_notes' => 'brug kapot', 'to_repair' => '1']);
check(q_one('SELECT status FROM toys WHERE id = 1')['status'] === 'reparatie', 'op reparatie gezet');
check(str_contains(post_form('/index.php?p=loan_create', ['toy_id' => 1, 'member_id' => 2]), 'kan niet uitgeleend worden'), 'reparatie niet uit te lenen');

// Verlengen
$before = open_loan(4)['due_on'];
post_form('/index.php?p=loan_extend&id=' . open_loan(4)['id'], []);
check(open_loan(4)['due_on'] === add_days(max($before, today()), 21), 'verlengen');

// Leden
check(str_contains(post_form('/index.php?p=member_new', ['name' => 'Familie Test', 'phone' => '06-1']), 'Familie Test toegevoegd'), 'lid toevoegen');
post_form('/index.php?p=member_edit&id=2', ['name' => 'Familie de Vries', 'active' => '0']);
check(str_contains(post_form('/index.php?p=loan_create', ['toy_id' => 6, 'member_id' => 2]), 'geen actief lid'), 'inactief lid kan niet lenen');

// Beveiliging
check(request('POST', '/index.php?p=toy_new', ['code' => 'X', 'name' => 'Y'])[0] === 400, 'POST zonder CSRF-token geweigerd');
check(str_contains(post_form('/index.php?p=member_new', ['name' => '<script>alert(1)</script>']), '&lt;script&gt;'), 'HTML wordt ge-escaped');

echo $failures ? "\n$failures test(s) mislukt\n" : "\nAlle tests geslaagd\n";
exit($failures ? 1 : 0);
