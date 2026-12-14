<div class="heading">
  <h1>Speelgoed <span class="count"><?= count($toys) ?></span></h1>
  <a class="button" href="<?= e(url('toy_new')) ?>">+ Nieuw speelgoed</a>
</div>
<form class="filters" method="get">
  <input type="hidden" name="p" value="toys">
  <input type="search" name="q" value="<?= e($search) ?>" placeholder="Zoek op naam of code">
  <select name="categorie">
    <option value="">Alle categorieën</option>
    <?php foreach ($categories as $c): ?>
      <option <?= $c === $category ? 'selected' : '' ?>><?= e($c) ?></option>
    <?php endforeach ?>
  </select>
  <label class="check"><input type="checkbox" name="beschikbaar" value="1" <?= $availableOnly ? 'checked' : '' ?>> Alleen beschikbaar</label>
  <button class="secondary">Filter</button>
</form>
<?php if ($toys): ?>
<table>
  <thead><tr><th>Code</th><th>Naam</th><th>Categorie</th><th>Leeftijd</th><th>Status</th></tr></thead>
  <tbody>
  <?php foreach ($toys as $t): $link = e(url('toy', ['id' => $t['id']])); ?>
    <tr>
      <td><a href="<?= $link ?>"><?= e($t['code']) ?></a></td>
      <td><a href="<?= $link ?>"><?= e($t['name']) ?></a></td>
      <td><?= e($t['category']) ?></td>
      <td><?= age_range($t['age_min'], $t['age_max']) ?></td>
      <td><?= toy_status_badge($t) ?><?php if ($t['loan_id']): ?> <span class="small"><?= e($t['member_name']) ?></span><?php endif ?></td>
    </tr>
  <?php endforeach ?>
  </tbody>
</table>
<?php else: ?><p class="empty">Geen speelgoed gevonden.</p><?php endif ?>
