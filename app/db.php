<?php
declare(strict_types=1);

function db(): PDO
{
    static $pdo;
    if ($pdo === null) {
        $c = config();
        $pdo = new PDO($c['db_dsn'], $c['db_user'], $c['db_pass'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        if (str_starts_with($c['db_dsn'], 'sqlite:')) {
            $pdo->exec('PRAGMA foreign_keys = ON');
        }
    }
    return $pdo;
}

/** Voer een query uit met ?-parameters. */
function q(string $sql, array $params = []): PDOStatement
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}

function q_all(string $sql, array $params = []): array
{
    return q($sql, $params)->fetchAll();
}

function q_one(string $sql, array $params = []): ?array
{
    $row = q($sql, $params)->fetch();
    return $row === false ? null : $row;
}

function is_duplicate(PDOException $e): bool
{
    return $e->getCode() === '23000';  // zowel MySQL als SQLite
}

/** Maak de tabellen (opnieuw) aan. Werkt voor MySQL/MariaDB en SQLite. */
function create_schema(): void
{
    $sql = file_get_contents(dirname(__DIR__) . '/database/schema.sql');
    if (db()->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite') {
        $sql = str_replace('INT AUTO_INCREMENT PRIMARY KEY', 'INTEGER PRIMARY KEY AUTOINCREMENT', $sql);
        $sql = str_replace(' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4', '', $sql);
    }
    $sql = preg_replace('/--.*$/m', '', $sql);
    foreach (array_filter(array_map('trim', explode(';', $sql))) as $statement) {
        db()->exec($statement);
    }
}

function seed_demo(): void
{
    $today = today();
    foreach ([
        ['Familie Jansen', 'jansen@example.nl', '06-12345678', 'Dorpsstraat 1'],
        ['Familie de Vries', 'devries@example.nl', '06-23456789', 'Kerklaan 12'],
        ['Familie El Amrani', 'elamrani@example.nl', '06-34567890', 'Molenweg 7'],
    ] as $m) {
        q('INSERT INTO members (name, email, phone, address, member_since) VALUES (?, ?, ?, ?, ?)', [...$m, $today]);
    }
    foreach ([
        ['SP-001', 'Houten treinset', 'Bouwen & constructie', 3, 6, "20 rails\n3 wagons\n1 locomotief\n1 brug"],
        ['SP-002', 'Boerderij-puzzel', 'Puzzels', 2, 4, '12 puzzelstukken'],
        ['SP-003', 'Keukentje met pannen', 'Rollenspel', 2, 6, "1 keukentje\n2 pannen\n4 borden\n4 bestek"],
        ['SP-004', 'Ganzenbord', 'Gezelschapsspellen', 5, 99, "1 bord\n4 pionnen\n2 dobbelstenen"],
        ['SP-005', 'Loopfiets', 'Buitenspeelgoed', 2, 5, "1 loopfiets\n1 helm"],
        ['SP-006', 'Knikkerbaan', 'Bouwen & constructie', 4, 10, "40 bouwdelen\n20 knikkers"],
    ] as $t) {
        q('INSERT INTO toys (code, name, category, age_min, age_max, parts) VALUES (?, ?, ?, ?, ?, ?)', $t);
    }
    q('INSERT INTO news (title, body, published_on) VALUES (?, ?, ?)',
      ['Welkom op de nieuwe website', "Vanaf nu staat al ons speelgoed online.\n\nKijk op https://example.org voor meer.", add_days($today, -2)]);
    q('INSERT INTO news (title, body, published_on) VALUES (?, ?, ?)', ['Toekomstig bericht', 'Nog niet zichtbaar.', add_days($today, 5)]);
    $loan = 'INSERT INTO loans (toy_id, member_id, loaned_on, due_on, open_toy_id) VALUES (?, ?, ?, ?, ?)';
    q($loan, [1, 1, add_days($today, -10), add_days($today, 11), 1]);
    q($loan, [4, 2, add_days($today, -30), add_days($today, -9), 4]);
}
