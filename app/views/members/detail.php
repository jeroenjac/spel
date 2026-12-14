<div class="heading">
  <h1><?= e($member['name']) ?><?= (int)$member['active'] ? '' : ' <span class="badge muted">Inactief</span>' ?></h1>
  <a class="button secondary" href="<?= e(url('member_edit', ['id' => $member['id']])) ?>">Bewerken</a>
</div>
<div class="grid">
  <section class="card">
    <dl>
      <dt>Telefoon</dt><dd><?= e($member['phone'] ?: '–') ?></dd>
      <dt>E-mail</dt><dd><?php if ($member['email']): ?><a href="mailto:<?= e($member['email']) ?>"><?= e($member['email']) ?></a><?php else: ?>–<?php endif ?></dd>
      <dt>Adres</dt><dd><?= e($member['address'] ?: '–') ?></dd>
      <dt>Lid sinds</dt><dd><?= e(datum($member['member_since'])) ?></dd>
      <?php if ($member['notes']): ?><dt>Notities</dt><dd><?= e($member['notes']) ?></dd><?php endif ?>
    </dl>
  </section>
  <?php if ((int)$member['active']): ?>
  <section class="card">
    <h3>Uitlenen</h3>
    <form method="post" action="<?= e(url('loan_create')) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="member_id" value="<?= e($member['id']) ?>">
      <input type="hidden" name="next" value="<?= e(current_page()) ?>">
      <label>Speelgoed
        <select name="toy_id" required>
          <option value="">Kies beschikbaar speelgoed…</option>
          <?php foreach ($available as $t): ?><option value="<?= e($t['id']) ?>"><?= e($t['code']) ?> · <?= e($t['name']) ?></option><?php endforeach ?>
        </select>
      </label>
      <button>Uitlenen (<?= (int)config()['loan_days'] ?> dagen)</button>
    </form>
  </section>
  <?php endif ?>
</div>

<h2>Uitleningen</h2>
<?php if ($loans): ?>
<table>
  <thead><tr><th>Speelgoed</th><th>Uitgeleend</th><th>Terug op</th><th>Teruggebracht</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($loans as $l): ?>
    <tr>
      <td><a href="<?= e(url('toy', ['id' => $l['toy_id']])) ?>"><?= e($l['code']) ?> · <?= e($l['toy_name']) ?></a></td>
      <td><?= e(datum($l['loaned_on'])) ?></td>
      <td><?= $l['returned_on'] ? e(datum($l['due_on'])) : due_html($l['due_on']) ?></td>
      <td><?php if ($l['returned_on']): ?><?= e(datum($l['returned_on'])) ?><?= (int)$l['complete'] ? '' : ' <span class="badge warn">incompleet</span>' ?><?php else: ?>–<?php endif ?></td>
      <td class="actions"><?= $l['returned_on'] ? '<span class="small">' . e($l['return_notes']) . '</span>' : loan_actions((int)$l['id']) ?></td>
    </tr>
  <?php endforeach ?>
  </tbody>
</table>
<?php else: ?><p class="empty">Nog niets geleend.</p><?php endif ?>
