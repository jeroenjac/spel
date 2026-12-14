<div class="heading">
  <h1>Nieuws <span class="count"><?= count($items) ?></span></h1>
  <a class="button" href="<?= e(url('news_new')) ?>">+ Nieuw bericht</a>
</div>
<p class="hint">Deze berichten staan op de website onder "Nieuws"; de nieuwste drie ook op de voorpagina.</p>
<?php if ($items): ?>
<table>
  <thead><tr><th>Datum</th><th>Titel</th><th>Tekst</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($items as $n): ?>
    <tr>
      <td><?= e(datum($n['published_on'])) ?><?= $n['published_on'] > today() ? ' <span class="badge info">gepland</span>' : '' ?></td>
      <td><a href="<?= e(url('news_edit', ['id' => $n['id']])) ?>"><?= e($n['title']) ?></a><?= $n['image'] ? ' 🖼️' : '' ?></td>
      <td class="small"><?= e(excerpt($n['body'], 90)) ?></td>
      <td class="actions">
        <form method="post" action="<?= e(url('news_delete', ['id' => $n['id']])) ?>" class="inline"
              onsubmit="return confirm('Bericht verwijderen?')">
          <?= csrf_field() ?><button class="small secondary">Verwijderen</button>
        </form>
      </td>
    </tr>
  <?php endforeach ?>
  </tbody>
</table>
<?php else: ?><p class="empty">Nog geen berichten.</p><?php endif ?>
