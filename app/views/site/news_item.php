<p class="back"><a href="<?= e(url('nieuws')) ?>">← Alle nieuws</a></p>
<article class="news-full">
  <span class="date"><?= e(datum_lang($item['published_on'], false)) ?></span>
  <h1><?= e($item['title']) ?></h1>
  <div class="text"><?= rich_text($item['body']) ?></div>
  <?php if ($item['image']): ?><img src="<?= e(upload_url('nieuws', $item['image'])) ?>" alt=""><?php endif ?>
</article>
