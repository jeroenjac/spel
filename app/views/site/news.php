<h1>Nieuws</h1>
<?php if ($items): ?>
  <?php foreach ($items as $n): ?>
    <article class="news-item card">
      <?php if ($n['image']): ?><img src="<?= e(upload_url('nieuws', $n['image'])) ?>" alt="" loading="lazy"><?php endif ?>
      <div>
        <span class="date"><?= e(datum_lang($n['published_on'], false)) ?></span>
        <h2><a href="<?= e(url('nieuws', ['id' => $n['id']])) ?>"><?= e($n['title']) ?></a></h2>
        <p><?= e(excerpt($n['body'], 220)) ?></p>
      </div>
    </article>
  <?php endforeach ?>
<?php else: ?><p class="empty">Nog geen nieuws.</p><?php endif ?>
