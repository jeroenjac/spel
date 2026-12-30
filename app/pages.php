<?php
declare(strict_types=1);
// Alle pagina's. Elke functie hoort bij een ?p=... in de URL (zie public/index.php).

const OPEN_LOANS_SQL = "
    SELECT l.*, t.code, t.name AS toy_name, m.name AS member_name, m.phone, m.email
    FROM loans l JOIN toys t ON t.id = l.toy_id JOIN members m ON m.id = l.member_id
    WHERE l.returned_on IS NULL";

// Elk speelgoed met (indien uitgeleend) de openstaande uitlening erbij.
const TOYS_SQL = "
    SELECT t.*, l.id AS loan_id, l.due_on, m.id AS member_id, m.name AS member_name
    FROM toys t
    LEFT JOIN loans l ON l.toy_id = t.id AND l.returned_on IS NULL
    LEFT JOIN members m ON m.id = l.member_id";

// ---------------------------------------------------------------- inloggen

function page_login(): void
{
    if (is_post()) {
        check_csrf();
        if (hash_equals((string)config()['password'], post('password'))) {
            session_regenerate_id(true);
            $_SESSION['logged_in'] = true;
            redirect(url('dashboard'));
        }
        flash('Onjuist wachtwoord.', 'error');
    }
    render('login', [], 'Inloggen');
}

function page_logout(): void
{
    $_SESSION = [];
    session_destroy();
    redirect(url('login'));
}

// ---------------------------------------------------------------- overzicht

function page_dashboard(): void
{
    $today = today();
    render('dashboard', [
        'overdue'  => q_all(OPEN_LOANS_SQL . ' AND l.due_on < ? ORDER BY l.due_on', [$today]),
        'due_soon' => q_all(OPEN_LOANS_SQL . ' AND l.due_on BETWEEN ? AND ? ORDER BY l.due_on', [$today, add_days($today, 7)]),
        'stats' => [
            'toys'      => q("SELECT COUNT(*) FROM toys WHERE status <> 'afgevoerd'")->fetchColumn(),
            'on_loan'   => q('SELECT COUNT(*) FROM loans WHERE returned_on IS NULL')->fetchColumn(),
            'in_repair' => q("SELECT COUNT(*) FROM toys WHERE status = 'reparatie'")->fetchColumn(),
            'members'   => q('SELECT COUNT(*) FROM members WHERE active = 1')->fetchColumn(),
        ],
    ], 'Overzicht');
}

// ---------------------------------------------------------------- speelgoed

function find_toy(): array
{
    return q_one(TOYS_SQL . ' WHERE t.id = ?', [(int)($_GET['id'] ?? 0)]) ?? not_found();
}

function toy_categories(): array
{
    return q('SELECT DISTINCT category FROM toys WHERE category IS NOT NULL ORDER BY category')->fetchAll(PDO::FETCH_COLUMN);
}

function page_toys(): void
{
    $search = trim((string)($_GET['q'] ?? ''));
    $category = (string)($_GET['categorie'] ?? '');
    $availableOnly = ($_GET['beschikbaar'] ?? '') === '1';
    $status = (string)($_GET['status'] ?? '');

    $sql = TOYS_SQL . " WHERE t.status <> 'afgevoerd'";
    $params = [];
    if ($search !== '') {
        $sql .= ' AND (t.name LIKE ? OR t.code LIKE ? OR t.description LIKE ?)';
        array_push($params, "%$search%", "%$search%", "%$search%");
    }
    if ($category !== '') {
        $sql .= ' AND t.category = ?';
        $params[] = $category;
    }
    if ($availableOnly) {
        $sql .= " AND l.id IS NULL AND t.status = 'actief'";
    }
    if (isset(TOY_STATUSES[$status])) {
        $sql .= ' AND t.status = ?';
        $params[] = $status;
    }
    render('toys/index', [
        'toys' => q_all($sql . ' ORDER BY t.code', $params),
        'search' => $search, 'category' => $category, 'availableOnly' => $availableOnly,
        'categories' => toy_categories(),
    ], 'Speelgoed');
}

function page_toy(): void
{
    $toy = find_toy();
    render('toys/detail', [
        'toy' => $toy,
        'history' => q_all('SELECT l.*, m.name AS member_name FROM loans l JOIN members m ON m.id = l.member_id
                            WHERE l.toy_id = ? ORDER BY l.loaned_on DESC, l.id DESC', [$toy['id']]),
        'members' => q_all('SELECT id, name FROM members WHERE active = 1 ORDER BY name'),
    ], $toy['name']);
}

/** Lees het speelgoedformulier uit. Geeft [data, fouten]. */
function toy_form_data(): array
{
    $data = [
        'code' => strtoupper(post('code')),
        'name' => post('name'),
        'category' => post_or_null('category'),
        'age_min' => post_or_null('age_min'),
        'age_max' => post_or_null('age_max'),
        'parts' => post_or_null('parts'),
        'description' => post_or_null('description'),
        'status' => post('status') ?: 'actief',
    ];
    $errors = [];
    if ($data['code'] === '') $errors[] = 'Code is verplicht.';
    if ($data['name'] === '') $errors[] = 'Naam is verplicht.';
    if (!isset(TOY_STATUSES[$data['status']])) $errors[] = 'Ongeldige status.';
    foreach (['age_min', 'age_max'] as $key) {
        if ($data[$key] !== null) {
            if (!ctype_digit($data[$key])) $errors[] = 'Leeftijd moet een getal zijn.';
            else $data[$key] = (int)$data[$key];
        }
    }
    return [$data, $errors];
}

function save_toy(?int $id): void
{
    check_csrf();
    [$data, $errors] = toy_form_data();
    $current = $id ? q_one('SELECT image FROM toys WHERE id = ?', [$id])['image'] : null;
    $image = $current;
    if (!$errors) {
        try {
            $uploaded = save_uploaded_image('image', 'speelgoed', $data['code']);
            if ($uploaded || post('remove_image') === '1') {
                $image = $uploaded;
            }
        } catch (RuntimeException $e) {
            $errors[] = $e->getMessage();
        }
    }
    if (!$errors) {
        $values = [...array_values($data), $image];
        try {
            if ($id === null) {
                q('INSERT INTO toys (code, name, category, age_min, age_max, parts, description, status, image)
                   VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)', $values);
                $id = (int)db()->lastInsertId();
                flash("{$data['name']} toegevoegd.");
            } else {
                q('UPDATE toys SET code = ?, name = ?, category = ?, age_min = ?, age_max = ?, parts = ?,
                   description = ?, status = ?, image = ? WHERE id = ?', [...$values, $id]);
                flash('Wijzigingen opgeslagen.');
            }
            if ($current !== $image) {
                delete_upload('speelgoed', $current);
            }
            redirect(url('toy', ['id' => $id]));
        } catch (PDOException $e) {
            if (!is_duplicate($e)) throw $e;
            $errors[] = "Code {$data['code']} bestaat al.";
            if ($image !== $current) delete_upload('speelgoed', $image);
        }
    }
    foreach ($errors as $error) flash($error, 'error');
    render('toys/form', ['toy' => ['id' => $id, 'image' => $current] + $data, 'categories' => toy_categories()],
        $id ? 'Speelgoed bewerken' : 'Nieuw speelgoed');
}

function page_toy_new(): void
{
    if (is_post()) {
        save_toy(null);
        return;
    }
    render('toys/form', ['toy' => ['id' => null, 'status' => 'actief'], 'categories' => toy_categories()], 'Nieuw speelgoed');
}

function page_toy_edit(): void
{
    $toy = find_toy();
    if (is_post()) {
        save_toy((int)$toy['id']);
        return;
    }
    render('toys/form', ['toy' => $toy, 'categories' => toy_categories()], 'Speelgoed bewerken');
}

// ---------------------------------------------------------------- leden

function find_member(): array
{
    return q_one('SELECT * FROM members WHERE id = ?', [(int)($_GET['id'] ?? 0)]) ?? not_found();
}

function page_members(): void
{
    $search = trim((string)($_GET['q'] ?? ''));
    $showInactive = ($_GET['inactief'] ?? '') === '1';
    $sql = 'SELECT m.*,
              (SELECT COUNT(*) FROM loans l WHERE l.member_id = m.id AND l.returned_on IS NULL) AS open_loans,
              (SELECT COUNT(*) FROM loans l WHERE l.member_id = m.id AND l.returned_on IS NULL AND l.due_on < ?) AS overdue
            FROM members m WHERE 1 = 1';
    $params = [today()];
    if (!$showInactive) {
        $sql .= ' AND m.active = 1';
    }
    if ($search !== '') {
        $sql .= ' AND (m.name LIKE ? OR m.email LIKE ? OR m.phone LIKE ?)';
        array_push($params, "%$search%", "%$search%", "%$search%");
    }
    render('members/index', [
        'members' => q_all($sql . ' ORDER BY m.name', $params),
        'search' => $search, 'showInactive' => $showInactive,
    ], 'Leden');
}

function page_member(): void
{
    $member = find_member();
    render('members/detail', [
        'member' => $member,
        'loans' => q_all('SELECT l.*, t.code, t.name AS toy_name FROM loans l JOIN toys t ON t.id = l.toy_id
                          WHERE l.member_id = ? ORDER BY l.returned_on IS NOT NULL, l.loaned_on DESC, l.id DESC',
                          [$member['id']]),
        'available' => q_all("SELECT t.id, t.code, t.name FROM toys t WHERE t.status = 'actief'
                              AND NOT EXISTS (SELECT 1 FROM loans l WHERE l.toy_id = t.id AND l.returned_on IS NULL)
                              ORDER BY t.code"),
    ], $member['name']);
}

function save_member(?int $id): void
{
    check_csrf();
    $data = [
        'name' => post('name'),
        'email' => post_or_null('email'),
        'phone' => post_or_null('phone'),
        'address' => post_or_null('address'),
        'notes' => post_or_null('notes'),
        'active' => post('active') === '0' ? 0 : 1,
    ];
    if ($data['name'] === '') {
        flash('Naam is verplicht.', 'error');
        render('members/form', ['member' => ['id' => $id] + $data], $id ? 'Lid bewerken' : 'Nieuw lid');
        return;
    }
    $values = array_values($data);
    if ($id === null) {
        q('INSERT INTO members (name, email, phone, address, notes, active, member_since) VALUES (?, ?, ?, ?, ?, ?, ?)',
          [...$values, today()]);
        $id = (int)db()->lastInsertId();
        flash("{$data['name']} toegevoegd.");
    } else {
        q('UPDATE members SET name = ?, email = ?, phone = ?, address = ?, notes = ?, active = ? WHERE id = ?',
          [...$values, $id]);
        flash('Wijzigingen opgeslagen.');
    }
    redirect(url('member', ['id' => $id]));
}

function page_member_new(): void
{
    if (is_post()) {
        save_member(null);
        return;
    }
    render('members/form', ['member' => ['id' => null, 'active' => 1]], 'Nieuw lid');
}

function page_member_edit(): void
{
    $member = find_member();
    if (is_post()) {
        save_member((int)$member['id']);
        return;
    }
    render('members/form', ['member' => $member], 'Lid bewerken');
}

// ---------------------------------------------------------------- uitleningen

function find_open_loan(): array
{
    return q_one(OPEN_LOANS_SQL . ' AND l.id = ?', [(int)($_GET['id'] ?? 0)]) ?? not_found();
}

function page_loans(): void
{
    render('loans/index', ['loans' => q_all(OPEN_LOANS_SQL . ' ORDER BY l.due_on')], 'Uitgeleend');
}

/** Teruggeefdatum uit het formulier, of anders vandaag + de ingestelde termijn. */
function resolve_due_on(?string $posted): string
{
    return ($posted && $posted >= today()) ? $posted : add_days(today(), (int)config()['loan_days']);
}

function page_loan_create(): void
{
    if (!is_post()) not_found();
    check_csrf();
    $fallback = url('loans');
    $toy = q_one('SELECT * FROM toys WHERE id = ?', [(int)post('toy_id')]);
    $member = q_one('SELECT * FROM members WHERE id = ?', [(int)post('member_id')]);

    $dueOn = resolve_due_on(post_or_null('due_on'));

    if (!$toy || !$member) {
        flash('Kies een speelgoed én een lid.', 'error');
    } elseif ($toy['status'] !== 'actief') {
        flash("{$toy['name']} kan niet uitgeleend worden (status: {$toy['status']}).", 'error');
    } elseif (!(int)$member['active']) {
        flash("{$member['name']} is geen actief lid.", 'error');
    } else {
        try {
            q('INSERT INTO loans (toy_id, member_id, loaned_on, due_on, open_toy_id) VALUES (?, ?, ?, ?, ?)',
              [$toy['id'], $member['id'], today(), $dueOn, $toy['id']]);
            flash("{$toy['name']} uitgeleend aan {$member['name']}.");
        } catch (PDOException $e) {
            if (!is_duplicate($e)) throw $e;
            flash("{$toy['name']} is al uitgeleend.", 'error');
        }
    }
    redirect_back($fallback);
}

function page_loan_return(): void
{
    $loan = find_open_loan();
    $toy = q_one('SELECT * FROM toys WHERE id = ?', [$loan['toy_id']]);
    if (is_post()) {
        check_csrf();
        $complete = post('complete') === '1';
        $notes = post_or_null('return_notes');
        if (!$complete && $notes === null) {
            flash('Beschrijf wat er ontbreekt of kapot is.', 'error');
        } else {
            q('UPDATE loans SET returned_on = ?, complete = ?, return_notes = ?, open_toy_id = NULL WHERE id = ?',
              [today(), $complete ? 1 : 0, $notes, $loan['id']]);
            if (post('to_repair') === '1') {
                q("UPDATE toys SET status = 'reparatie' WHERE id = ?", [$loan['toy_id']]);
            }
            flash("{$loan['toy_name']} teruggebracht.");
            redirect(url('toy', ['id' => $loan['toy_id']]));
        }
    }
    render('loans/return', ['loan' => $loan, 'toy' => $toy], 'Terugbrengen');
}

function page_loan_extend(): void
{
    if (!is_post()) not_found();
    check_csrf();
    $loan = find_open_loan();
    $due = resolve_due_on(post_or_null('due_on'));
    q('UPDATE loans SET due_on = ?, extensions = extensions + 1 WHERE id = ?', [$due, $loan['id']]);
    flash("{$loan['toy_name']} verlengd tot " . datum($due) . '.');
    redirect_back(url('loans'));
}

// ---------------------------------------------------------------- nieuws (website)

function find_news(): array
{
    return q_one('SELECT * FROM news WHERE id = ?', [(int)($_GET['id'] ?? 0)]) ?? not_found();
}

function page_news(): void
{
    render('news/index', ['items' => q_all('SELECT * FROM news ORDER BY published_on DESC, id DESC')], 'Nieuws');
}

function save_news(?array $item): void
{
    check_csrf();
    $data = ['title' => post('title'), 'body' => post('body'), 'published_on' => post('published_on') ?: today()];
    $errors = [];
    if ($data['title'] === '') $errors[] = 'Titel is verplicht.';
    if ($data['body'] === '') $errors[] = 'Tekst is verplicht.';
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $data['published_on'])) $errors[] = 'Ongeldige datum.';
    $current = $item['image'] ?? null;
    $image = $current;
    if (!$errors) {
        try {
            $uploaded = save_uploaded_image('image', 'nieuws', $data['title']);
            if ($uploaded || post('remove_image') === '1') $image = $uploaded;
        } catch (RuntimeException $e) {
            $errors[] = $e->getMessage();
        }
    }
    if ($errors) {
        foreach ($errors as $error) flash($error, 'error');
        render('news/form', ['item' => ['id' => $item['id'] ?? null, 'image' => $current] + $data],
            $item ? 'Bericht bewerken' : 'Nieuw bericht');
        return;
    }
    if ($item === null) {
        q('INSERT INTO news (title, body, published_on, image) VALUES (?, ?, ?, ?)', [...array_values($data), $image]);
        flash('Bericht geplaatst.');
    } else {
        q('UPDATE news SET title = ?, body = ?, published_on = ?, image = ? WHERE id = ?',
          [...array_values($data), $image, $item['id']]);
        if ($current !== $image) delete_upload('nieuws', $current);
        flash('Bericht opgeslagen.');
    }
    redirect(url('news'));
}

function page_news_new(): void
{
    if (is_post()) {
        save_news(null);
        return;
    }
    render('news/form', ['item' => ['id' => null, 'published_on' => today()]], 'Nieuw bericht');
}

function page_news_edit(): void
{
    $item = find_news();
    if (is_post()) {
        save_news($item);
        return;
    }
    render('news/form', ['item' => $item], 'Bericht bewerken');
}

function page_news_delete(): void
{
    if (!is_post()) not_found();
    check_csrf();
    $item = find_news();
    q('DELETE FROM news WHERE id = ?', [$item['id']]);
    delete_upload('nieuws', $item['image']);
    flash("Bericht \"{$item['title']}\" verwijderd.");
    redirect(url('news'));
}

// ---------------------------------------------------------------- agenda (website)

function page_events(): void
{
    render('events/index', [
        'upcoming' => q_all('SELECT * FROM events WHERE event_date >= ? ORDER BY event_date', [today()]),
        'past' => q_all('SELECT * FROM events WHERE event_date < ? ORDER BY event_date DESC', [today()]),
    ], 'Agenda');
}

function page_event_create(): void
{
    if (!is_post()) not_found();
    check_csrf();
    $date = post('event_date');
    $until = post('until') ?: $date;
    $closed = post('closed') === '1' ? 1 : 0;
    $title = post('title') ?: ($closed ? 'Gesloten' : '');
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $until) || $until < $date) {
        flash('Kies een geldige datum.', 'error');
    } elseif ($title === '') {
        flash('Omschrijving is verplicht.', 'error');
    } else {
        // Bij een periode (bv. een vakantie) komt er één regel per openingsdag in die periode.
        $days = $date === $until ? [$date] : opening_days_between($date, $until);
        if (!$days) {
            flash('In die periode valt geen openingsdag.', 'error');
            redirect(url('events'));
        }
        foreach ($days as $day) {
            q('INSERT INTO events (event_date, title, closed) VALUES (?, ?, ?)', [$day, $title, $closed]);
        }
        flash(count($days) === 1 ? 'Toegevoegd aan de agenda.' : count($days) . ' zaterdagen toegevoegd aan de agenda.');
    }
    redirect(url('events'));
}

function page_event_delete(): void
{
    if (!is_post()) not_found();
    check_csrf();
    q('DELETE FROM events WHERE id = ?', [(int)($_GET['id'] ?? 0)]);
    flash('Verwijderd uit de agenda.');
    redirect(url('events'));
}

/** Alle openingsdagen (bv. zaterdagen) tussen twee datums, inclusief. */
function opening_days_between(string $from, string $until): array
{
    $days = [];
    $d = new DateTimeImmutable($from);
    while ($d->format('Y-m-d') <= $until) {
        if ((int)$d->format('N') === (int)config()['opening_day']) {
            $days[] = $d->format('Y-m-d');
        }
        $d = $d->modify('+1 day');
    }
    return $days;
}

// ---------------------------------------------------------------- statistieken

const STAT_PERIODS = ['3' => '3 maanden', '6' => '6 maanden', '12' => '12 maanden', 'alles' => 'Alles'];
const STAT_SORTS = [
    'aantal' => 'count', 'dagen' => 'days', 'gemiddeld' => 'avg', 'bezetting' => 'occupancy',
    'verlengd' => 'extensions', 'te_laat' => 'late', 'laatst' => 'last', 'naam' => 'name', 'code' => 'code',
];

function days_between(string $from, string $to): int
{
    return (int)(new DateTimeImmutable($from))->diff(new DateTimeImmutable($to))->days;
}

// Uitleenstatistieken. Duren worden in PHP berekend, zodat het op MySQL én SQLite hetzelfde werkt.
function page_stats(): void
{
    $today = today();
    $period = (string)($_GET['periode'] ?? '12');
    if (!isset(STAT_PERIODS[$period])) $period = '12';
    $from = $period === 'alles' ? null : (new DateTimeImmutable($today))->modify("-$period months")->format('Y-m-d');
    $category = (string)($_GET['categorie'] ?? '');
    $sort = (string)($_GET['sort'] ?? 'aantal');
    if (!isset(STAT_SORTS[$sort])) $sort = 'aantal';
    $showAll = ($_GET['toon'] ?? '') === 'alles';

    $loans = q_all('SELECT toy_id, loaned_on, due_on, returned_on, extensions FROM loans'
        . ($from ? ' WHERE loaned_on >= ?' : '') . ' ORDER BY loaned_on', $from ? [$from] : []);
    $from ??= $loans[0]['loaned_on'] ?? $today;
    $periodDays = max(1, days_between($from, $today));

    $toys = [];
    foreach (q_all('SELECT id, code, name, category, status FROM toys ORDER BY code') as $t) {
        $toys[$t['id']] = $t + ['count' => 0, 'days' => 0, 'extensions' => 0, 'late' => 0, 'returned' => 0,
                                'returned_days' => 0, 'last' => null, 'out' => false];
    }
    $totals = ['loans' => 0, 'returned' => 0, 'returned_days' => 0, 'extended' => 0, 'late' => 0];
    $months = [];
    for ($m = new DateTimeImmutable(substr($from, 0, 7) . '-01'); $m->format('Y-m') <= substr($today, 0, 7); $m = $m->modify('+1 month')) {
        $months[$m->format('Y-m')] = 0;
    }
    foreach ($loans as $l) {
        if (!isset($toys[$l['toy_id']])) continue;
        $t = &$toys[$l['toy_id']];
        $end = $l['returned_on'] ?? $today;
        $days = days_between($l['loaned_on'], $end);
        $late = $end > $l['due_on'];
        $t['count']++;
        $t['days'] += $days;
        $t['extensions'] += (int)$l['extensions'];
        $t['late'] += $late ? 1 : 0;
        $t['last'] = max($t['last'] ?? '', $l['loaned_on']);
        if ($l['returned_on'] === null) {
            $t['out'] = true;
        } else {
            $t['returned']++;
            $t['returned_days'] += $days;
            $totals['returned']++;
            $totals['returned_days'] += $days;
            $totals['late'] += $late ? 1 : 0;
        }
        $totals['loans']++;
        $totals['extended'] += $l['extensions'] > 0 ? 1 : 0;
        $months[substr($l['loaned_on'], 0, 7)] = ($months[substr($l['loaned_on'], 0, 7)] ?? 0) + 1;
        unset($t);
    }
    foreach ($toys as &$t) {
        $t['avg'] = $t['returned'] ? $t['returned_days'] / $t['returned'] : null;
        $t['occupancy'] = min(1, $t['days'] / $periodDays);
    }
    unset($t);

    // Per categorie (over alle categorieën, los van het filter).
    $categories = [];
    foreach ($toys as $t) {
        if ($t['status'] === 'afgevoerd' && !$t['count']) continue;
        $c = $t['category'] ?: 'Zonder categorie';
        $categories[$c] ??= ['toys' => 0, 'count' => 0, 'days' => 0, 'loaned' => 0];
        $categories[$c]['toys']++;
        $categories[$c]['count'] += $t['count'];
        $categories[$c]['days'] += $t['days'];
        $categories[$c]['loaned'] += $t['count'] ? 1 : 0;
    }
    uasort($categories, fn($a, $b) => $b['count'] <=> $a['count']);

    $list = array_filter($toys, fn($t) => ($category === '' || ($t['category'] ?: 'Zonder categorie') === $category)
        && !($t['status'] === 'afgevoerd' && !$t['count']));
    $never = array_filter($list, fn($t) => $t['count'] === 0);
    $key = STAT_SORTS[$sort];
    uasort($list, fn($a, $b) => in_array($key, ['name', 'code'], true)
        ? strnatcasecmp($a[$key], $b[$key])
        : [$b[$key] ?? -1, $b['count'], $a['name']] <=> [$a[$key] ?? -1, $a['count'], $b['name']]);
    $listed = array_filter($list, fn($t) => $t['count'] > 0);

    render('stats/index', [
        'period' => $period, 'from' => $from, 'periodDays' => $periodDays, 'category' => $category,
        'sort' => $sort, 'showAll' => $showAll, 'totals' => $totals, 'months' => $months,
        'categories' => $categories, 'listed' => $listed, 'never' => $never,
        'activeToys' => count(array_filter($toys, fn($t) => $t['status'] !== 'afgevoerd')),
        'loanedToys' => count(array_filter($toys, fn($t) => $t['count'] > 0)),
        'maxCount' => max([1, ...array_column($toys, 'count')]),
    ], 'Statistieken');
}
