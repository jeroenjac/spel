<p class="back"><a href="<?= e(url('speelgoed')) ?>">← Alle speelgoed</a></p>
<article class="toy-detail">
  <div class="toy-image large">
    <?php if ($toy['image']): ?><img src="<?= e(upload_url('speelgoed', $toy['image'])) ?>" alt="<?= e($toy['name']) ?>">
    <?php else: ?><span>🧸</span><?php endif ?>
  </div>
  <div>
    <span class="category"><?= e($toy['category']) ?></span>
    <h1><?= e($toy['name']) ?></h1>
    <p>
      <?= ($toy['loan_id'] || $toy['status'] !== 'actief') ? '<span class="pill out">Op dit moment uitgeleend</span>' : '<span class="pill in">Beschikbaar</span>' ?>
    </p>
    <dl>
      <dt>Code</dt><dd><?= e($toy['code']) ?></dd>
      <?php if ($toy['age_min'] !== null): ?><dt>Leeftijd</dt><dd><?= age_range($toy['age_min'], $toy['age_max'], 'jaar') ?></dd><?php endif ?>
    </dl>
    <?php if ($toy['description']): ?><div class="text"><?= rich_text($toy['description']) ?></div><?php endif ?>
    <?php $parts = array_filter(array_map('trim', explode("\n", (string)$toy['parts']))); ?>
    <?php if ($parts): ?>
      <h3>Wat zit erin?</h3>
      <ul><?php foreach ($parts as $part): ?><li><?= e($part) ?></li><?php endforeach ?></ul>
    <?php endif ?>
    <p class="hint">Lenen kan op zaterdagochtend in de bibliotheek. <a href="<?= e(url('hoe-werkt-het')) ?>">Hoe werkt het?</a></p>
  </div>
</article>
