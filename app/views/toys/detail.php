<div class="heading">
  <h1><?= e($toy['code']) ?> · <?= e($toy['name']) ?> <?= toy_status_badge($toy) ?></h1>
  <div>
    <a class="button secondary" href="<?= e(asset('index.php?' . http_build_query(['p' => 'speelgoed', 'id' => $toy['id']]))) ?>" target="_blank">Op website ↗</a>
    <a class="button secondary" href="<?= e(url('toy_edit', ['id' => $toy['id']])) ?>">Bewerken</a>
  </div>
</div>

<div class="grid">
  <section class="card">
    <?php if ($toy['image']): ?><img class="toy-photo" src="<?= e(upload_url('speelgoed', $toy['image'])) ?>" alt=""><?php endif ?>
    <dl>
      <dt>Categorie</dt><dd><?= e($toy['category'] ?: '–') ?></dd>
      <dt>Leeftijd</dt><dd><?= age_range($toy['age_min'], $toy['age_max'], 'jaar') ?: '–' ?></dd>
      <?php if ($toy['description']): ?><dt>Omschrijving</dt><dd><?= rich_text($toy['description']) ?></dd><?php endif ?>
    </dl>
    <?php $parts = array_filter(array_map('trim', explode("\n", (string)$toy['parts']))); ?>
    <?php if ($parts): ?>
      <h3>Onderdelen</h3>
      <ul><?php foreach ($parts as $part): ?><li><?= e($part) ?></li><?php endforeach ?></ul>
    <?php endif ?>
  </section>

  <section class="card">
    <?php if ($toy['loan_id']): ?>
      <h3>Uitgeleend</h3>
      <p>Aan <a href="<?= e(url('member', ['id' => $toy['member_id']])) ?>"><?= e($toy['member_name']) ?></a>,
         terug op <?= due_html($toy['due_on']) ?>.</p>
      <?= loan_actions((int)$toy['loan_id']) ?>
    <?php elseif ($toy['status'] === 'actief'): ?>
      <h3>Uitlenen</h3>
      <form method="post" action="<?= e(url('loan_create')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="toy_id" value="<?= e($toy['id']) ?>">
        <input type="hidden" name="next" value="<?= e(current_page()) ?>">
        <label>Aan lid
          <input type="text" id="member-search" placeholder="Typ een naam…" autocomplete="off" required>
          <input type="hidden" name="member_id" id="member-search-id">
        </label>
        <ul class="search-results" id="member-search-results"></ul>
        <label>Terug op
          <input type="date" name="due_on" value="<?= e(add_days(today(), (int)config()['loan_days'])) ?>" onclick="if(!this.dataset.opened){this.dataset.opened='1';this.showPicker && this.showPicker();}" onblur="this.dataset.opened=''" required>
        </label>
        <button>Uitlenen</button>
      </form>
      <script>
      (function () {
        var members = <?= json_encode(array_map(
            fn($m) => ['id' => (int)$m['id'], 'label' => $m['name']],
            $members
        ), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
        var input = document.getElementById('member-search');
        var hidden = document.getElementById('member-search-id');
        var list = document.getElementById('member-search-results');

        input.addEventListener('input', function () {
          hidden.value = '';
          var q = input.value.trim().toLowerCase();
          list.innerHTML = '';
          if (!q) return;
          members.filter(function (m) { return m.label.toLowerCase().includes(q); })
            .slice(0, 15)
            .forEach(function (m) {
              var li = document.createElement('li');
              li.textContent = m.label;
              li.addEventListener('click', function () {
                input.value = m.label;
                hidden.value = m.id;
                list.innerHTML = '';
              });
              list.appendChild(li);
            });
        });
      })();
      </script>
    <?php else: ?>
      <p>Dit speelgoed is <?= e(strtolower(TOY_STATUSES[$toy['status']] ?? $toy['status'])) ?> en kan niet uitgeleend worden.</p>
    <?php endif ?>
  </section>
</div>

<h2>Geschiedenis</h2>
<?php if ($history): ?>
<table>
  <thead><tr><th>Lid</th><th>Uitgeleend</th><th>Terug op</th><th>Teruggebracht</th><th>Opmerking</th></tr></thead>
  <tbody>
  <?php foreach ($history as $l): ?>
    <tr>
      <td><a href="<?= e(url('member', ['id' => $l['member_id']])) ?>"><?= e($l['member_name']) ?></a></td>
      <td><?= e(datum($l['loaned_on'])) ?></td>
      <td><?= e(datum($l['due_on'])) ?></td>
      <td><?php if ($l['returned_on']): ?><?= e(datum($l['returned_on'])) ?><?= (int)$l['complete'] ? '' : ' <span class="badge warn">incompleet</span>' ?><?php else: ?>–<?php endif ?></td>
      <td class="small"><?= e($l['return_notes']) ?></td>
    </tr>
  <?php endforeach ?>
  </tbody>
</table>
<?php else: ?><p class="empty">Nog nooit uitgeleend.</p><?php endif ?>
