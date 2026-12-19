<?php
// Vult de database met ca. een jaar aan VERZONNEN uitleningen, voor demo's van de statistieken.
//   php bin/demo-uitleningen.php [--opnieuw] [--maanden=12] [--seed=42]
// Gebruikt het speelgoed dat al in de database staat en maakt zo nodig verzonnen gezinnen aan
// (Familie ... (demo), met @example.nl-adressen). Alleen voor test- en demo-omgevingen, nooit live:
// met --opnieuw worden ALLE bestaande uitleningen gewist.
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit("Alleen vanaf de commandline te gebruiken.\n");
}
require dirname(__DIR__) . '/app/bootstrap.php';

$opts = getopt('', ['opnieuw', 'maanden:', 'seed:']);
$months = max(1, (int)($opts['maanden'] ?? 12));
mt_srand((int)($opts['seed'] ?? 42));
$loanDays = (int)config()['loan_days'];
$openingDay = (int)config()['opening_day'];   // 6 = zaterdag
$today = today();

if (q_one('SELECT COUNT(*) AS n FROM loans')['n'] > 0) {
    if (!isset($opts['opnieuw'])) {
        exit("Er staan al uitleningen in de database. Gebruik --opnieuw om ze ALLEMAAL te wissen en opnieuw te vullen.\n");
    }
    q('DELETE FROM loans');
}
$toys = array_column(q_all("SELECT id FROM toys WHERE status = 'actief'"), 'id');
if (count($toys) < 10) {
    exit("Te weinig speelgoed (" . count($toys) . "). Importeer eerst het speelgoed (bin/import-wordpress.php).\n");
}

function rnd(): float { return mt_rand() / mt_getrandmax(); }
function pick(array $weights): int|string|null
{
    $total = array_sum($weights);
    if ($total <= 0) return null;
    $r = rnd() * $total;
    foreach ($weights as $key => $w) {
        if (($r -= $w) <= 0) return $key;
    }
    return array_key_last($weights);
}

$start = (new DateTimeImmutable($today))->modify("-$months months");
$start = $start->modify('+' . (($openingDay - (int)$start->format('w') + 7) % 7) . ' days')->format('Y-m-d');

// Gesloten zaterdagen: kerstvakantie en drie weken zomervakantie.
$isClosed = function (string $d): bool {
    $md = substr($d, 5);
    return $md >= '12-24' || $md <= '01-03' || ($md >= '07-18' && $md <= '08-08');
};
$nextOpen = function (string $d) use ($isClosed): string {
    while ($isClosed($d)) $d = add_days($d, 7);
    return $d;
};

// Verzonnen gezinnen tot er minstens 30 actieve leden zijn.
$surnames = ['Bakker', 'Visser', 'Smit', 'Meijer', 'de Boer', 'Mulder', 'de Groot', 'Bos', 'Vos', 'Peters',
    'Hendriks', 'van Leeuwen', 'Dekker', 'Brouwer', 'de Wit', 'Dijkstra', 'Smits', 'de Graaf', 'van der Meer',
    'Kok', 'Jacobs', 'de Haan', 'Vermeulen', 'van den Heuvel', 'van der Veen', 'van den Broek', 'de Bruijn',
    'Schouten', 'Willems', 'Hoekstra', 'Koster', 'Prins', 'Huisman', 'Peeters', 'Kuipers'];
$have = (int)q_one('SELECT COUNT(*) AS n FROM members WHERE active = 1')['n'];
$added = 0;
foreach ($surnames as $i => $s) {
    if ($have + $added >= 30) break;
    $name = "Familie $s (demo)";
    if (q_one('SELECT id FROM members WHERE name = ?', [$name])) continue;
    $slug = strtolower(preg_replace('/[^a-z]/i', '', $s));
    q('INSERT INTO members (name, email, phone, address, member_since, notes) VALUES (?, ?, ?, ?, ?, ?)', [
        $name, "$slug@example.nl", sprintf('06-%08d', 10000000 + $i * 7919), 'Verzonnen adres ' . ($i + 1),
        add_days($start, -mt_rand(0, 700)), 'Verzonnen gezin voor demo-statistieken.',
    ]);
    $added++;
}
$members = [];
foreach (q_all('SELECT id FROM members WHERE active = 1') as $m) {
    $members[$m['id']] = 0.3 + rnd() * 1.4;            // sommige gezinnen lenen vaker
}

// Populariteit per stuk: een paar toppers, veel middenmoters, ca. 12% wordt nooit geleend.
$popularity = [];
foreach ($toys as $id) {
    $popularity[$id] = rnd() < 0.12 ? 0.0 : exp((rnd() + rnd() + rnd() - 1.5) * 1.6);
}

$busyUntil = [];    // toy_id => datum waarop het weer terug is (null = nog uitgeleend)
$memberOpen = [];   // member_id => lijst met terugbrengdata
$rows = [];
for ($day = $start; $day <= $today; $day = add_days($day, 7)) {
    if ($isClosed($day)) continue;
    $month = (int)substr($day, 5, 2);
    $season = match (true) { in_array($month, [7, 8], true) => 0.6, in_array($month, [11, 12, 1], true) => 1.25, default => 1.0 };
    $n = (int)round((10 + mt_rand(0, 8)) * $season);
    for ($k = 0; $k < $n; $k++) {
        $available = [];
        foreach ($popularity as $id => $w) {
            if (!array_key_exists($id, $busyUntil) || ($busyUntil[$id] !== null && $busyUntil[$id] <= $day)) $available[$id] = $w;
        }
        $candidates = [];
        foreach ($members as $id => $w) {
            $open = count(array_filter($memberOpen[$id] ?? [], fn($r) => $r === null || $r > $day));
            if ($open < 3) $candidates[$id] = $w;
        }
        $toy = pick($available);
        $member = pick($candidates);
        if ($toy === null || $member === null) break;

        // Afloop: meestal op tijd, soms 1-3× verlengd, soms te laat.
        $r = rnd();
        $extensions = 0;
        if ($r < 0.65) {
            $weeks = rnd() < 0.15 ? 1 : (rnd() < 0.35 ? 2 : 3);
        } elseif ($r < 0.87) {
            $extensions = rnd() < 0.7 ? 1 : (rnd() < 0.75 ? 2 : 3);
            $weeks = 3 * ($extensions + 1) - (rnd() < 0.4 ? 1 : 0);
        } else {
            $weeks = 3 + mt_rand(1, 4);
        }
        $returned = $nextOpen(add_days($day, 7 * $weeks));
        $done = 0;                                       // verlengingen die vóór vandaag al gebeurd zijn
        for ($i = 1; $i <= $extensions; $i++) {
            if (add_days($day, $loanDays * $i) <= $today) $done++;
        }
        $open = $returned > $today;
        $incomplete = !$open && rnd() < 0.04;
        $rows[] = [
            $toy, $member, $day, add_days($day, $loanDays * ($done + 1)), $open ? null : $returned,
            $open ? null : ($incomplete ? 0 : 1), $incomplete ? 'Er mist een onderdeel (verzonnen).' : null,
            $done, $open ? $toy : null,
        ];
        $busyUntil[$toy] = $open ? null : $returned;
        $memberOpen[$member][] = $open ? null : $returned;
    }
}

db()->beginTransaction();
foreach ($rows as $row) {
    q('INSERT INTO loans (toy_id, member_id, loaned_on, due_on, returned_on, complete, return_notes, extensions, open_toy_id)
       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)', $row);
}
db()->commit();

$open = count(array_filter($rows, fn($r) => $r[4] === null));
$extended = count(array_filter($rows, fn($r) => $r[7] > 0));
printf("%d verzonnen uitleningen aangemaakt vanaf %s (%d nu uitgeleend, %d verlengd), %d verzonnen gezinnen toegevoegd.\n",
    count($rows), datum($start), $open, $extended, $added);
