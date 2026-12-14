<?php
declare(strict_types=1);
// De publieke website. Elke functie hoort bij een ?p=... in de URL (zie public/index.php).

const SITE_PAGES = [
    'home' => 'Welkom',
    'agenda' => 'Agenda',
    'hoe-werkt-het' => 'Hoe werkt het',
    'speelgoed' => 'Speelgoed',
    'nieuws' => 'Nieuws',
    'vrijwilligers' => 'Vrijwilligers',
    'contact' => 'Contact',
];
const TOYS_PER_PAGE = 48;

function site_page(string $view, string $title, array $vars = []): void
{
    render("site/$view", $vars, $title, 'site/layout');
}

/**
 * De komende openingsdagen, met eventuele sluiting of activiteit uit de agenda erbij.
 * Geeft een lijst met ['date' => ..., 'open' => bool, 'notes' => [...]] terug.
 */
function upcoming_schedule(int $weeks = 8): array
{
    $from = today();
    $until = add_days($from, 7 * $weeks);
    $events = [];
    foreach (q_all('SELECT * FROM events WHERE event_date BETWEEN ? AND ? ORDER BY event_date, id', [$from, $until]) as $ev) {
        $events[$ev['event_date']][] = $ev;
    }
    $days = [];
    foreach (opening_days_between($from, $until) as $date) {
        $days[$date] = ['date' => $date, 'open' => true, 'regular' => true, 'notes' => []];
    }
    foreach ($events as $date => $list) {
        $days[$date] ??= ['date' => $date, 'open' => true, 'regular' => false, 'notes' => []];
        foreach ($list as $ev) {
            if ((int)$ev['closed']) {
                $days[$date]['open'] = false;
            }
            $days[$date]['notes'][] = $ev['title'];
        }
    }
    ksort($days);
    // Een extra activiteit op een andere dag dan de openingsdag is geen opening, maar wel een agendapunt.
    return array_values($days);
}

function published_news(int $limit = 100): array
{
    return q_all('SELECT * FROM news WHERE published_on <= ? ORDER BY published_on DESC, id DESC LIMIT ' . (int)$limit, [today()]);
}

// ---------------------------------------------------------------- pagina's

function site_home(): void
{
    $schedule = upcoming_schedule(6);
    $next = null;
    foreach ($schedule as $day) {
        if ($day['open'] && $day['regular']) { $next = $day; break; }
    }
    site_page('home', 'Welkom', [
        'next' => $next,
        'news' => published_news(3),
        'toyCount' => q("SELECT COUNT(*) FROM toys WHERE status <> 'afgevoerd'")->fetchColumn(),
    ]);
}

function site_agenda(): void
{
    site_page('agenda', 'Agenda', ['schedule' => upcoming_schedule(12)]);
}

function site_toys(): void
{
    if (isset($_GET['id'])) {
        $toy = q_one("SELECT t.*, l.id AS loan_id FROM toys t
                      LEFT JOIN loans l ON l.toy_id = t.id AND l.returned_on IS NULL
                      WHERE t.id = ? AND t.status <> 'afgevoerd'", [(int)$_GET['id']]) ?? not_found();
        site_page('toy', $toy['name'], ['toy' => $toy]);
        return;
    }
    $search = trim((string)($_GET['q'] ?? ''));
    $category = (string)($_GET['categorie'] ?? '');
    $availableOnly = ($_GET['beschikbaar'] ?? '') === '1';
    $where = " WHERE t.status <> 'afgevoerd'";
    $params = [];
    if ($search !== '') {
        $where .= ' AND (t.name LIKE ? OR t.code LIKE ? OR t.description LIKE ?)';
        array_push($params, "%$search%", "%$search%", "%$search%");
    }
    if ($category !== '') {
        $where .= ' AND t.category = ?';
        $params[] = $category;
    }
    if ($availableOnly) {
        $where .= " AND l.id IS NULL AND t.status = 'actief'";
    }
    $from = ' FROM toys t LEFT JOIN loans l ON l.toy_id = t.id AND l.returned_on IS NULL';
    $total = (int)q('SELECT COUNT(*)' . $from . $where, $params)->fetchColumn();
    $pages = max(1, (int)ceil($total / TOYS_PER_PAGE));
    $page = min($pages, max(1, (int)($_GET['pagina'] ?? 1)));
    $toys = q_all('SELECT t.id, t.code, t.name, t.category, t.age_min, t.age_max, t.image, t.status, l.id AS loan_id'
        . $from . $where . ' ORDER BY t.name LIMIT ' . TOYS_PER_PAGE . ' OFFSET ' . (($page - 1) * TOYS_PER_PAGE), $params);
    site_page('toys', 'Speelgoed', [
        'toys' => $toys, 'total' => $total, 'page' => $page, 'pages' => $pages,
        'search' => $search, 'category' => $category, 'availableOnly' => $availableOnly,
        'categories' => q_all("SELECT category, COUNT(*) AS n FROM toys WHERE category IS NOT NULL AND status <> 'afgevoerd'
                               GROUP BY category ORDER BY category"),
    ]);
}

function site_news(): void
{
    if (isset($_GET['id'])) {
        $item = q_one('SELECT * FROM news WHERE id = ? AND published_on <= ?', [(int)$_GET['id'], today()]) ?? not_found();
        site_page('news_item', $item['title'], ['item' => $item]);
        return;
    }
    site_page('news', 'Nieuws', ['items' => published_news()]);
}

function site_how(): void { site_page('how', 'Hoe werkt het'); }
function site_volunteers(): void { site_page('volunteers', 'Vrijwilligers'); }
function site_contact(): void { site_page('contact', 'Contact'); }
