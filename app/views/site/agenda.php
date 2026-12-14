<h1>Agenda</h1>
<p class="lead">We zijn elke zaterdag open van <?= e(config()['opening_hours']) ?> uur in de bibliotheek in Maarn,
  behalve in de (basis)schoolvakanties. Hieronder de komende weken.</p>
<ul class="schedule">
  <?php foreach ($schedule as $day): ?>
    <li class="<?= $day['open'] ? 'open' : 'closed' ?>">
      <span class="day"><?= e(datum_lang($day['date'])) ?></span>
      <span class="status">
        <?php if (!$day['open']): ?>
          Gesloten<?= $day['notes'] ? ': ' . e(implode(', ', $day['notes'])) : '' ?>
        <?php elseif ($day['regular']): ?>
          Open <?= e(config()['opening_hours']) ?>
          <?php foreach ($day['notes'] as $note): ?><span class="note">✨ <?= e($note) ?></span><?php endforeach ?>
        <?php else: ?>
          <?= e(implode(', ', $day['notes'])) ?>
        <?php endif ?>
      </span>
    </li>
  <?php endforeach ?>
</ul>
<p class="hint">Adres: Bibliotheek Z-O-U-T in Dorpshuis De Twee Marken, Trompplein 5, Maarn.</p>
