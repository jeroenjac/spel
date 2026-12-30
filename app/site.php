<?php
declare(strict_types=1);
// De publieke website. Elke functie hoort bij een ?p=... in de URL (zie public/index.php).
// Uitgeklede testversie: alleen het assortiment. De rest van de website blijft voorlopig
// bij WordPress (zie docs/WERKWIJZE-EN-STAPPENPLAN.md, stappen 3-4).

const TOYS_PER_PAGE = 48;

function site_page(string $view, string $title, array $vars = []): void
{
    render("site/$view", $vars, $title, 'site/layout');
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
