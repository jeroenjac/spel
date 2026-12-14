<h1>Agenda</h1>
<p class="hint">De speelotheek is standaard elke <?= e(['', 'maandag', 'dinsdag', 'woensdag', 'donderdag', 'vrijdag', 'zaterdag', 'zondag'][(int)config()['opening_day']]) ?>
  open (<?= e(config()['opening_hours']) ?>). Hier zet je de uitzonderingen en bijzondere activiteiten; de website toont ze automatisch.</p>

<form method="post" action="<?= e(url('event_create')) ?>" class="card">
  <?= csrf_field() ?>
  <div class="row">
    <label>Datum <input type="date" name="event_date" required min="<?= e(today()) ?>"></label>
    <label>t/m <small>(optioneel, voor een periode)</small> <input type="date" name="until"></label>
    <label class="grow">Omschrijving <input name="title" placeholder="Bv. Kerstvakantie, of: Voorlezen in de bibliotheek"></label>
  </div>
  <label class="check"><input type="checkbox" name="closed" value="1" checked> Speelotheek is dan <strong>gesloten</strong></label>
  <p class="small">Bij een periode komt elke openingsdag in die periode in de agenda.</p>
  <button>Toevoegen</button>
</form>

<h2>Komend <span class="count"><?= count($upcoming) ?></span></h2>
<?php if ($upcoming): ?>
<table>
  <thead><tr><th>Datum</th><th>Omschrijving</th><th></th><th></th></tr></thead>
  <tbody>
  <?php foreach ($upcoming as $ev): ?>
    <tr>
      <td><?= e(datum_lang($ev['event_date'])) ?></td>
      <td><?= e($ev['title']) ?></td>
      <td><?= (int)$ev['closed'] ? '<span class="badge warn">Gesloten</span>' : '<span class="badge ok">Activiteit</span>' ?></td>
      <td class="actions">
        <form method="post" action="<?= e(url('event_delete', ['id' => $ev['id']])) ?>" class="inline">
          <?= csrf_field() ?><button class="small secondary">Verwijderen</button>
        </form>
      </td>
    </tr>
  <?php endforeach ?>
  </tbody>
</table>
<?php else: ?><p class="empty">Geen bijzonderheden gepland.</p><?php endif ?>
