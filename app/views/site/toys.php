<h1>Speelgoed</h1>
<p class="lead">Al ons speelgoed (<?= (int)$total ?><?= $search || $category || $availableOnly ? ' gevonden' : '' ?>). Kom het op zaterdagochtend lenen!</p>

<form class="toy-filters card" method="get">
  <input type="hidden" name="p" value="speelgoed">
  <input type="search" name="q" value="<?= e($search) ?>" placeholder="Speelgoed zoeken…" aria-label="Zoeken">
  <select name="categorie" aria-label="Categorie">
    <option value="">Alle categorieën</option>
    <?php foreach ($categories as $c): ?>
      <option value="<?= e($c['category']) ?>" <?= $c['category'] === $category ? 'selected' : '' ?>><?= e($c['category']) ?> (<?= (int)$c['n'] ?>)</option>
    <?php endforeach ?>
  </select>
  <label><input type="checkbox" name="beschikbaar" value="1" <?= $availableOnly ? 'checked' : '' ?>> Nu beschikbaar</label>
  <button class="button">Zoeken</button>
</form>

<?php if ($toys): ?>
<div class="toy-grid">
  <?php foreach ($toys as $t): ?>
    <a class="toy-card" href="<?= e(url('speelgoed', ['id' => $t['id']])) ?>">
      <div class="toy-image">
        <?php if ($t['image']): ?><img src="<?= e(upload_url('speelgoed', $t['image'])) ?>" alt="" loading="lazy">
        <?php else: ?><span>🧸</span><?php endif ?>
      </div>
      <span class="category"><?= e($t['category']) ?></span>
      <h3><?= e($t['name']) ?></h3>
      <?= ($t['loan_id'] || $t['status'] !== 'actief') ? '<span class="pill out">Uitgeleend</span>' : '<span class="pill in">Beschikbaar</span>' ?>
    </a>
  <?php endforeach ?>
</div>
<?php if ($pages > 1): ?>
<nav class="pagination" aria-label="Pagina's">
  <?php for ($i = 1; $i <= $pages; $i++): ?>
    <?php $params = array_filter(['q' => $search, 'categorie' => $category, 'beschikbaar' => $availableOnly ? '1' : '', 'pagina' => $i > 1 ? $i : '']); ?>
    <a href="<?= e(url('speelgoed', $params)) ?>" <?= $i === $page ? 'aria-current="page"' : '' ?>><?= $i ?></a>
  <?php endfor ?>
</nav>
<?php endif ?>
<?php else: ?>
  <p class="empty">Geen speelgoed gevonden. <a href="<?= e(url('speelgoed')) ?>">Toon alles</a></p>
<?php endif ?>
