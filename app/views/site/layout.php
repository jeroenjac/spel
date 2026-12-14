<?php $current = (string)($_GET['p'] ?? 'home'); $c = config(); ?>
<!doctype html>
<html lang="nl">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= $current === 'home' ? e($c['site_name']) : e($title) . ' · ' . e($c['site_name']) ?></title>
  <meta name="description" content="<?= e($c['site_name']) ?>: speelgoed lenen in Maarn, net als boeken in de bibliotheek. <?= e($c['tagline']) ?>">
  <link rel="stylesheet" href="<?= e(asset('assets/site.css')) ?>">
  <link rel="icon" href="<?= e(asset('assets/logo.png')) ?>">
</head>
<body>
  <header class="site-header">
    <div class="wrap header-inner">
      <a class="brand" href="./">
        <img src="<?= e(asset('assets/logo.png')) ?>" alt="" width="56" height="56">
        <span><strong><?= e($c['site_name']) ?></strong><small><?= e($c['tagline']) ?></small></span>
      </a>
      <input type="checkbox" id="menu-toggle" hidden>
      <label for="menu-toggle" class="menu-button" aria-label="Menu">☰</label>
      <nav class="site-nav">
        <?php foreach (SITE_PAGES as $slug => $label): ?>
          <a href="<?= $slug === 'home' ? './' : e(url($slug)) ?>" <?= $slug === $current ? 'aria-current="page"' : '' ?>><?= e($label) ?></a>
        <?php endforeach ?>
      </nav>
    </div>
  </header>

  <main class="wrap">
    <?= $content ?>
  </main>

  <footer class="site-footer">
    <div class="wrap footer-grid">
      <div>
        <h3>Openingstijden</h3>
        <p>Elke <?= e(['', 'maandag', 'dinsdag', 'woensdag', 'donderdag', 'vrijdag', 'zaterdag', 'zondag'][(int)$c['opening_day']]) ?>
           <?= e($c['opening_hours']) ?> uur,<br>behalve in de schoolvakanties.<br>
           <a href="<?= e(url('agenda')) ?>">Bekijk de agenda</a></p>
      </div>
      <div>
        <h3>Adres</h3>
        <p>Bibliotheek in Dorpshuis De Twee Marken<br>Trompplein 5, 3951 CR Maarn</p>
      </div>
      <div>
        <h3>Contact</h3>
        <p><a href="mailto:<?= e($c['email']) ?>"><?= e($c['email']) ?></a></p>
        <p class="social">
          <?php if ($c['facebook']): ?><a href="<?= e($c['facebook']) ?>" target="_blank" rel="noopener">Facebook</a><?php endif ?>
          <?php if ($c['instagram']): ?><a href="<?= e($c['instagram']) ?>" target="_blank" rel="noopener">Instagram</a><?php endif ?>
        </p>
      </div>
    </div>
    <div class="wrap footer-bottom">
      © <?= date('Y') ?> <?= e($c['site_name']) ?> · <a href="beheer/">Beheer</a>
    </div>
  </footer>
</body>
</html>
