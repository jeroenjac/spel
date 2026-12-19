<?php $loggedIn = config()['password'] === '' || !empty($_SESSION['logged_in']); $p = $_GET['p'] ?? 'dashboard'; ?>
<!doctype html>
<html lang="nl">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title) ?> · Speelotheek</title>
  <link rel="stylesheet" href="<?= e(asset('assets/beheer.css')) ?>">
  <link rel="icon" href="<?= e(asset('assets/logo.png')) ?>">
</head>
<body>
  <header class="topbar">
    <a class="brand" href="<?= e(url('dashboard')) ?>">🧸 Speelotheek <small>beheer</small></a>
    <?php if ($loggedIn): ?>
    <nav>
      <?php foreach (['dashboard' => 'Overzicht', 'toy' => 'Speelgoed', 'member' => 'Leden', 'loan' => 'Uitgeleend', 'news' => 'Nieuws', 'event' => 'Agenda', 'stat' => 'Statistieken'] as $section => $label):
        $target = ['dashboard' => 'dashboard', 'toy' => 'toys', 'member' => 'members', 'loan' => 'loans', 'news' => 'news', 'event' => 'events', 'stat' => 'stats'][$section]; ?>
        <a href="<?= e(url($target)) ?>" <?= str_starts_with($p, $section) ? 'class="active"' : '' ?>><?= $label ?></a>
      <?php endforeach ?>
      <a href="<?= e(asset('')) ?: './' ?>" target="_blank">Website ↗</a>
      <?php if (config()['password'] !== ''): ?><a href="<?= e(url('logout')) ?>">Uitloggen</a><?php endif ?>
    </nav>
    <?php endif ?>
  </header>
  <main>
    <?php foreach (take_flashes() as [$type, $message]): ?>
      <div class="flash <?= e($type) ?>"><?= e($message) ?></div>
    <?php endforeach ?>
    <?= $content ?>
  </main>
</body>
</html>
