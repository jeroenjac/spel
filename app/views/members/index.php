<div class="heading">
  <h1>Leden <span class="count"><?= count($members) ?></span></h1>
  <a class="button" href="<?= e(url('member_new')) ?>">+ Nieuw lid</a>
</div>
<form class="filters" method="get">
  <input type="hidden" name="p" value="members">
  <input type="search" name="q" value="<?= e($search) ?>" placeholder="Zoek op naam, e-mail of telefoon">
  <label class="check"><input type="checkbox" name="inactief" value="1" <?= $showInactive ? 'checked' : '' ?>> Ook inactieve leden</label>
  <button class="secondary">Filter</button>
</form>
<?php if ($members): ?>
<table>
  <thead><tr><th>Naam</th><th>Telefoon</th><th>E-mail</th><th>Lid sinds</th><th>Geleend</th></tr></thead>
  <tbody>
  <?php foreach ($members as $m): ?>
    <tr <?= (int)$m['active'] ? '' : 'class="inactive"' ?>>
      <td><a href="<?= e(url('member', ['id' => $m['id']])) ?>"><?= e($m['name']) ?></a></td>
      <td><?= e($m['phone']) ?></td>
      <td><?= e($m['email']) ?></td>
      <td><?= e(datum($m['member_since'])) ?></td>
      <td><?= e($m['open_loans']) ?><?php if ((int)$m['overdue']): ?> <span class="badge warn"><?= e($m['overdue']) ?> te laat</span><?php endif ?></td>
    </tr>
  <?php endforeach ?>
  </tbody>
</table>
<?php else: ?><p class="empty">Geen leden gevonden.</p><?php endif ?>
