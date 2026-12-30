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
        <input type="text" id="toy-search" placeholder="Typ een code of naam…" autocomplete="off" required>
        <input type="hidden" name="toy_id" id="toy-search-id">
      </label>
      <ul class="search-results" id="toy-search-results"></ul>
      <label>Terug op
        <input type="date" name="due_on" value="<?= e(add_days(today(), (int)config()['loan_days'])) ?>" onclick="if(!this.dataset.opened){this.dataset.opened='1';this.showPicker && this.showPicker();}" onblur="this.dataset.opened=''" required>
      </label>
      <button>Uitlenen</button>
    </form>
  </section>
  <script>
  (function () {
    var toys = <?= json_encode(array_map(
        fn($t) => ['id' => (int)$t['id'], 'label' => $t['code'] . ' · ' . $t['name']],
        $available
    ), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
    var input = document.getElementById('toy-search');
    var hidden = document.getElementById('toy-search-id');
    var list = document.getElementById('toy-search-results');

    input.addEventListener('input', function () {
      hidden.value = '';
      var q = input.value.trim().toLowerCase();
      list.innerHTML = '';
      if (!q) return;
      toys.filter(function (t) { return t.label.toLowerCase().includes(q); })
        .slice(0, 15)
        .forEach(function (t) {
          var li = document.createElement('li');
          li.textContent = t.label;
          li.addEventListener('click', function () {
            input.value = t.label;
            hidden.value = t.id;
            list.innerHTML = '';
          });
          list.appendChild(li);
        });
    });
  })();
  </script>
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
