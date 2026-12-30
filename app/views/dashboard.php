<h1>Overzicht</h1>
<div class="stats">
  <a class="stat" href="<?= e(url('toys')) ?>"><strong><?= e($stats['toys']) ?></strong>speelgoed</a>
  <a class="stat" href="<?= e(url('loans')) ?>"><strong><?= e($stats['on_loan']) ?></strong>uitgeleend</a>
  <a class="stat" href="<?= e(url('toys', ['status' => 'reparatie'])) ?>"><strong><?= e($stats['in_repair']) ?></strong>in reparatie</a>
  <a class="stat" href="<?= e(url('members')) ?>"><strong><?= e($stats['members']) ?></strong>actieve leden</a>
</div>

<h2>Te laat <span class="count"><?= count($overdue) ?></span></h2>
<?= $overdue ? loans_table($overdue) : '<p class="empty">Niets te laat. 🎉</p>' ?>

<h2>Komende 7 dagen terug <span class="count"><?= count($due_soon) ?></span></h2>
<?= $due_soon ? loans_table($due_soon) : '<p class="empty">Deze week hoeft niets terug.</p>' ?>
