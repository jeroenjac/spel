<?php
// Eenvoudige end-to-end tests: zet de database klaar en klikt door de app via HTTP.
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
require dirname(__DIR__) . '/app/pages.php';

$base = getenv('BASE');
$cookies = [];
$failures = 0;

function request(string $method, string $path, array $form = []): array
{
    global $base, $cookies;
    $headers = ['Cookie: ' . http_build_query($cookies, '', '; ')];
    $content = http_build_query($form);
    if ($method === 'POST' && isset($form['__file'])) {   // multipart met een foto
        [$field, $filename, $bytes] = $form['__file'];
        unset($form['__file']);
        $boundary = 'b' . bin2hex(random_bytes(8));
        $content = '';
        foreach ($form as $k => $v) {
            $content .= "--$boundary\r\nContent-Disposition: form-data; name=\"$k\"\r\n\r\n$v\r\n";
        }
        $content .= "--$boundary\r\nContent-Disposition: form-data; name=\"$field\"; filename=\"$filename\"\r\n"
            . "Content-Type: application/octet-stream\r\n\r\n$bytes\r\n--$boundary--\r\n";
        $headers[] = "Content-Type: multipart/form-data; boundary=$boundary";
    } elseif ($method === 'POST') {
        $headers[] = 'Content-Type: application/x-www-form-urlencoded';
    }
    $ctx = stream_context_create(['http' => [
        'method' => $method, 'header' => implode("\r\n", $headers),
        'content' => $content, 'follow_location' => 0, 'ignore_errors' => true,
    ]]);
    $body = file_get_contents($base . $path, false, $ctx);
    $status = (int)explode(' ', $http_response_header[0])[1];
    $location = null;
    foreach ($http_response_header as $h) {
        if (preg_match('/^Set-Cookie: ([^=]+)=([^;]*)/i', $h, $m)) $cookies[$m[1]] = urldecode($m[2]);
        if (preg_match('/^Location: (.*)$/i', $h, $m)) $location = trim($m[1]);
    }
    if ($location !== null) {  // redirect volgen
        return request('GET', str_starts_with($location, 'http') ? substr($location, strlen($base)) : $location);
    }
    return [$status, $body];
}

function get(string $path): string { return request('GET', $path)[1]; }

function post_form(string $path, array $form): string
{
    preg_match('/name="csrf" value="([^"]+)"/', get('/beheer/index.php?p=toy_new'), $m);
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
    [$status, $body] = request('GET', "/beheer/index.php?p=$p");
    check($status === 200 && !str_contains($body, 'Fatal error') && !str_contains($body, 'Warning'), "pagina $p laadt");
}
check(request('GET', '/beheer/index.php?p=bestaatniet')[0] === 404, 'onbekende pagina geeft 404');
check(request('GET', '/beheer/index.php?p=toy&id=999')[0] === 404, 'onbekend speelgoed geeft 404');

$html = get('/beheer/index.php?p=dashboard');
check(str_contains($html, 'Ganzenbord') && str_contains($html, 'te laat'), 'overzicht toont te laat');

// Speelgoed toevoegen, dubbele code
check(str_contains(post_form('/beheer/index.php?p=toy_new', ['code' => 'sp-100', 'name' => 'Memory']), 'Memory toegevoegd'), 'speelgoed toevoegen');
check(str_contains(post_form('/beheer/index.php?p=toy_new', ['code' => 'SP-100', 'name' => 'Nog een']), 'bestaat al'), 'dubbele code geweigerd');
check(str_contains(post_form('/beheer/index.php?p=toy_edit&id=2', ['code' => 'SP-002', 'name' => 'Dierenpuzzel', 'status' => 'actief']), 'Dierenpuzzel'), 'speelgoed bewerken');

// Zoeken en filteren
$html = get('/beheer/index.php?p=toys&q=puzzel');
check(str_contains($html, 'Dierenpuzzel') && !str_contains($html, 'Loopfiets'), 'zoeken');
$html = get('/beheer/index.php?p=toys&beschikbaar=1');
check(!str_contains($html, 'Houten treinset') && str_contains($html, 'Loopfiets'), 'filter beschikbaar');

// Uitlenen en terugbrengen
post_form('/beheer/index.php?p=loan_create', ['toy_id' => 5, 'member_id' => 3]);
$loan = open_loan(5);
check($loan !== null && $loan['due_on'] === add_days(today(), 21), 'uitlenen met termijn van 21 dagen');
check(str_contains(post_form('/beheer/index.php?p=loan_create', ['toy_id' => 5, 'member_id' => 1]), 'al uitgeleend'), 'dubbel uitlenen geweigerd');

// Uitleentermijn aanpasbaar (issue #20)
post_form('/beheer/index.php?p=loan_create', ['toy_id' => 2, 'member_id' => 3, 'due_on' => add_days(today(), 7)]);
check(open_loan(2)['due_on'] === add_days(today(), 7), 'uitlenen met aangepaste termijn');
post_form('/beheer/index.php?p=loan_create', ['toy_id' => 3, 'member_id' => 3, 'due_on' => add_days(today(), -5)]);
check(open_loan(3)['due_on'] === add_days(today(), 21), 'datum in het verleden valt terug op standaardtermijn');
post_form("/beheer/index.php?p=loan_return&id={$loan['id']}", ['complete' => '1']);
check(open_loan(5) === null, 'terugbrengen');
post_form('/beheer/index.php?p=loan_create', ['toy_id' => 5, 'member_id' => 1]);
check(open_loan(5) !== null, 'na terugbrengen opnieuw uit te lenen');

// Incompleet terugbrengen
$loan = open_loan(1);
check(str_contains(post_form("/beheer/index.php?p=loan_return&id={$loan['id']}", ['complete' => '0']), 'Beschrijf wat er ontbreekt'), 'incompleet vereist opmerking');
check(open_loan(1) !== null, 'zonder opmerking niet teruggebracht');
post_form("/beheer/index.php?p=loan_return&id={$loan['id']}", ['complete' => '0', 'return_notes' => 'brug kapot', 'to_repair' => '1']);
check(q_one('SELECT status FROM toys WHERE id = 1')['status'] === 'reparatie', 'op reparatie gezet');
check(str_contains(post_form('/beheer/index.php?p=loan_create', ['toy_id' => 1, 'member_id' => 2]), 'kan niet uitgeleend worden'), 'reparatie niet uit te lenen');
$html = get('/beheer/index.php?p=toys&status=reparatie');
check(str_contains($html, 'Houten treinset') && !str_contains($html, 'Ganzenbord'), 'speelgoed filteren op status in reparatie');
check(str_contains(get('/beheer/index.php?p=dashboard'), 'p=toys&amp;status=reparatie'), 'dashboard: tegel "in reparatie" linkt naar het filter');

// Verlengen (issue #20): standaard vanaf vandaag, niet vanaf de huidige einddatum, en zelf te kiezen
post_form('/beheer/index.php?p=loan_extend&id=' . open_loan(2)['id'], []);
check(open_loan(2)['due_on'] === add_days(today(), 21), 'verlengen: standaard vanaf vandaag, niet vanaf de oude einddatum');
post_form('/beheer/index.php?p=loan_extend&id=' . open_loan(4)['id'], ['due_on' => add_days(today(), 45)]);
check(open_loan(4)['due_on'] === add_days(today(), 45), 'verlengen met eigen datum');
check((int)open_loan(4)['extensions'] === 1, 'verlengen telt het aantal verlengingen');

// Leden
check(str_contains(post_form('/beheer/index.php?p=member_new', ['name' => 'Familie Test', 'phone' => '06-1']), 'Familie Test toegevoegd'), 'lid toevoegen');
post_form('/beheer/index.php?p=member_edit&id=2', ['name' => 'Familie de Vries', 'active' => '0']);
check(str_contains(post_form('/beheer/index.php?p=loan_create', ['toy_id' => 6, 'member_id' => 2]), 'geen actief lid'), 'inactief lid kan niet lenen');

// Beveiliging
check(request('POST', '/beheer/index.php?p=toy_new', ['code' => 'X', 'name' => 'Y'])[0] === 400, 'POST zonder CSRF-token geweigerd');
check(str_contains(post_form('/beheer/index.php?p=member_new', ['name' => '<script>alert(1)</script>']), '&lt;script&gt;'), 'HTML wordt ge-escaped');

// Foto's bij speelgoed
$png = (function () { $im = imagecreatetruecolor(1200, 900); imagefill($im, 0, 0, imagecolorallocate($im, 200, 50, 50));
    ob_start(); imagepng($im); return ob_get_clean(); })();
$html = post_form('/beheer/index.php?p=toy_edit&id=3', ['code' => 'SP-003', 'name' => 'Keukentje met pannen', 'status' => 'actief',
    '__file' => ['image', 'keuken.png', $png]]);
$img = q_one('SELECT image FROM toys WHERE id = 3')['image'];
check($img !== null && is_file(upload_dir('speelgoed') . "/$img"), 'foto uploaden');
check($img !== null && max(array_slice(getimagesize(upload_dir("speelgoed") . "/$img"), 0, 2)) === 800, 'foto verkleind tot 800 px');
check(str_contains(post_form('/beheer/index.php?p=toy_edit&id=3', ['code' => 'SP-003', 'name' => 'Keukentje met pannen', 'status' => 'actief',
    '__file' => ['image', 'virus.png', 'dit is geen plaatje']]), 'Alleen JPG'), 'ongeldig bestand geweigerd');
post_form('/beheer/index.php?p=toy_edit&id=3', ['code' => 'SP-003', 'name' => 'Keukentje met pannen', 'status' => 'actief', 'remove_image' => '1']);
clearstatcache();
check(q_one('SELECT image FROM toys WHERE id = 3')['image'] === null && !is_file(upload_dir('speelgoed') . "/$img"), 'foto verwijderen');

// Nieuws en agenda in het beheer
check(str_contains(post_form('/beheer/index.php?p=news_new', ['title' => 'Sinterklaas', 'body' => 'De Sint komt!', 'published_on' => today()]), 'Bericht geplaatst'), 'nieuwsbericht plaatsen');
$sat = opening_days_between(add_days(today(), 1), add_days(today(), 30));
post_form('/beheer/index.php?p=event_create', ['event_date' => $sat[0], 'until' => $sat[1], 'title' => 'Kerstvakantie', 'closed' => '1']);
check((int)q('SELECT COUNT(*) FROM events WHERE closed = 1')->fetchColumn() === 2, 'vakantie als periode toevoegen');
post_form('/beheer/index.php?p=event_create', ['event_date' => $sat[2], 'title' => 'Voorlezen']);

// Publieke website
foreach (['', '?p=agenda', '?p=hoe-werkt-het', '?p=speelgoed', '?p=speelgoed&id=1', '?p=nieuws', '?p=vrijwilligers', '?p=contact'] as $q) {
    [$status, $body] = request('GET', "/index.php$q");
    check($status === 200 && !str_contains($body, 'Fatal error') && !str_contains($body, 'Warning'), "website $q laadt");
}
check(request('GET', '/index.php?p=bestaatniet')[0] === 404, 'website: onbekende pagina geeft 404');
$html = get('/index.php?p=speelgoed&q=knikker');
check(str_contains($html, 'Knikkerbaan') && !str_contains($html, 'Loopfiets'), 'website: speelgoed zoeken');
$html = get('/index.php?p=speelgoed&beschikbaar=1');
check(!str_contains($html, 'Ganzenbord') && str_contains($html, 'Knikkerbaan'), 'website: alleen beschikbaar');
check(str_contains(get('/index.php?p=speelgoed&id=4'), 'uitgeleend'), 'website: uitgeleend zichtbaar');
check(!str_contains(get('/index.php?p=speelgoed'), 'Familie'), 'website: geen ledennamen zichtbaar');
$html = get('/index.php?p=nieuws');
check(str_contains($html, 'Sinterklaas') && !str_contains($html, 'Toekomstig bericht'), 'website: alleen gepubliceerd nieuws');
check(str_contains(get('/index.php?p=nieuws&id=1'), '<a href="https://example.org"'), 'website: links in nieuws klikbaar');
$html = get('/index.php?p=agenda');
check(substr_count($html, 'Gesloten: Kerstvakantie') === 2 && str_contains($html, 'Voorlezen'), 'website: agenda met sluitingen en activiteit');
check(str_contains(get('/index.php'), 'Eerstvolgende keer open'), 'website: voorpagina toont volgende opening');

// Statistieken
foreach (['', '&periode=3', '&periode=alles&sort=bezetting&toon=alles', '&categorie=Puzzels&sort=naam', '&periode=onzin&sort=onzin'] as $q) {
    [$status, $body] = request('GET', "/beheer/index.php?p=stats$q");
    check($status === 200 && str_contains($body, 'Statistieken') && !str_contains($body, 'Warning') && !str_contains($body, 'Fatal error'), "statistieken $q laadt");
}
$html = get('/beheer/index.php?p=stats&periode=alles');
check(str_contains($html, 'Ganzenbord') && str_contains($html, 'Niet uitgeleend in deze periode'), 'statistieken tonen uitgeleend en niet-uitgeleend speelgoed');

echo $failures ? "\n$failures test(s) mislukt\n" : "\nAlle tests geslaagd\n";
exit($failures ? 1 : 0);
